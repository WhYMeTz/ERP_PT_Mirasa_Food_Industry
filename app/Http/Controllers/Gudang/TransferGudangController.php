<?php

namespace App\Http\Controllers\Gudang;

use App\Http\Controllers\Controller;
use App\Models\Akuntansi\DatJurnalHdr;
use App\Models\Gudang\DatTransferHdr;
use App\Models\MasterData\MstGudang;
use App\Services\Common\CodeGeneratorService;
use App\Services\Gudang\TransferGudangService;
use Barryvdh\DomPDF\Facade\Pdf;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TransferGudangController extends Controller
{
    public function __construct(
        protected TransferGudangService $transferService,
        protected CodeGeneratorService $codeGenerator
    ) {}

    /**
     * Tampilan daftar riwayat dokumen transfer antar-gudang
     */
    public function index(Request $request): View|JsonResponse
    {
        $filters = [
            'search'           => $request->input('search'),
            'gudang_asal_id'   => $request->input('gudang_asal_id'),
            'gudang_tujuan_id' => $request->input('gudang_tujuan_id'),
            'status_st'        => $request->input('status_st'),
            'tipe_transfer'    => $request->input('tipe_transfer'),
            'start_date'       => $request->input('start_date'),
            'end_date'         => $request->input('end_date'),
        ];

        $isAjaxRefresh = $request->boolean('ajax_refresh') || $request->ajax();
        if ($request->query->has('ajax_refresh')) {
            $request->query->remove('ajax_refresh');
        }

        $user = Auth::user();
        if ($user && !$user->isSuperAdmin()) {
            $filters['allowed_gudang_ids'] = $user->getAllowedGudangIds();
        }

        $perPage = (int) $request->input('per_page', 15);
        if (!in_array($perPage, [10, 15, 25, 50], true)) {
            $perPage = 15;
        }

        $transfers = $this->transferService->getPaginated($filters, $perPage);
        $kpiCounts = $this->transferService->getKpiCounts($filters);
        [$canViewHarga, $canViewNilai] = $this->getStokVisibility();

        $hasActiveFilter = trim((string) ($filters['search'] ?? '')) !== ''
            || !empty($filters['gudang_asal_id'])
            || !empty($filters['gudang_tujuan_id'])
            || !empty($filters['status_st'])
            || !empty($filters['tipe_transfer'])
            || !empty($filters['start_date'])
            || !empty($filters['end_date']);

        if ($isAjaxRefresh) {
            $html = view('gudang.transfer.partials.table-content', compact(
                'transfers',
                'perPage',
                'hasActiveFilter',
                'canViewHarga',
                'canViewNilai'
            ))->render();

            return response()->json([
                'status'      => 'success',
                'html'        => $html,
                'total'       => $transfers->total(),
                'has_filter'  => $hasActiveFilter,
                'permissions' => [
                    'can_view_harga' => $canViewHarga,
                    'can_view_nilai' => $canViewNilai,
                ],
            ]);
        }

        $gudangList = MstGudang::where('deleted_st', false)
            ->where('active_st', true)
            ->orderBy('gudang_nm')
            ->get();

        return view('gudang.transfer.index', compact(
            'transfers',
            'filters',
            'gudangList',
            'kpiCounts',
            'perPage',
            'hasActiveFilter',
            'canViewHarga',
            'canViewNilai'
        ));
    }

    /**
     * Export Rekap Transfer Antar-Gudang ke CSV (UTF-8 BOM)
     */
    public function exportCsv(Request $request): StreamedResponse
    {
        $filters = [
            'search'           => $request->input('search'),
            'gudang_asal_id'   => $request->input('gudang_asal_id'),
            'gudang_tujuan_id' => $request->input('gudang_tujuan_id'),
            'status_st'        => $request->input('status_st'),
            'tipe_transfer'    => $request->input('tipe_transfer'),
            'start_date'       => $request->input('start_date'),
            'end_date'         => $request->input('end_date'),
        ];

        $user = Auth::user();
        if ($user && !$user->isSuperAdmin()) {
            $filters['allowed_gudang_ids'] = $user->getAllowedGudangIds();
        }

        $items = $this->transferService->getExportItems($filters);
        [$canViewHarga, $canViewNilai] = $this->getStokVisibility();
        $filename = 'transfer-antar-gudang-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($items, $canViewHarga, $canViewNilai) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");

            $headers = [
                'No',
                'No Transfer',
                'Tanggal',
                'Status',
                'Gudang Asal',
                'Entitas Asal',
                'Gudang Tujuan',
                'Entitas Tujuan',
                'No Surat Jalan',
                'No Segel',
                'Sopir',
                'Nopol Kendaraan',
                'Kode Barang',
                'Nama Barang',
                'Batch No',
                'Grade',
                'Tgl Kadaluarsa',
                'Qty Kirim',
                'Qty Terima',
                'Qty Selisih',
                'Satuan',
            ];
            if ($canViewHarga) {
                $headers[] = 'Harga Satuan';
            }
            if ($canViewNilai) {
                $headers[] = 'Total Nilai';
            }
            $headers[] = 'Catatan';

            fputcsv($handle, $headers);

            foreach ($items as $idx => $item) {
                $hdr = $item->header;
                $qtyKirim = (float) $item->qty_transfer;
                $qtyTerima = $item->qty_terima !== null ? (float) $item->qty_terima : ($hdr?->isInTransit() ? 0.0 : $qtyKirim);
                $qtySelisih = (float) ($item->qty_selisih ?? 0);

                $row = [
                    $idx + 1,
                    $hdr?->transfer_no ?? '-',
                    $hdr?->transfer_tgl ? $hdr->transfer_tgl->format('Y-m-d') : '-',
                    $hdr?->status_st ?? '-',
                    $hdr?->gudangAsal?->gudang_nm ?? '-',
                    $hdr?->gudangAsal?->entity_cd ?? '-',
                    $hdr?->gudangTujuan?->gudang_nm ?? '-',
                    $hdr?->gudangTujuan?->entity_cd ?? '-',
                    $hdr?->no_surat_jalan ?: '-',
                    $hdr?->no_segel ?: '-',
                    $hdr?->sopir_nama ?: '-',
                    $hdr?->nopol_kendaraan ?: '-',
                    $item->barang?->barang_cd ?? '-',
                    $item->barang?->barang_nm ?? '-',
                    $item->batch_no ?? '-',
                    $item->grade_cd ?? '-',
                    $item->expired_tgl ? $item->expired_tgl->format('Y-m-d') : '-',
                    number_format($qtyKirim, 4, '.', ''),
                    $item->qty_terima !== null ? number_format($qtyTerima, 4, '.', '') : '-',
                    number_format($qtySelisih, 4, '.', ''),
                    $item->barang?->satuanDasar?->satuan_nm ?? 'Unit',
                ];
                if ($canViewHarga) {
                    $row[] = number_format((float) $item->harga_satuan, 2, '.', '');
                }
                if ($canViewNilai) {
                    $row[] = number_format((float) $item->total_harga, 2, '.', '');
                }
                $row[] = $item->catatan_txt ?: ($hdr?->catatan_txt ?: '-');

                fputcsv($handle, $row);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Formulir pencatatan transfer antar-gudang baru
     */
    public function create(Request $request): View
    {
        $user = Auth::user();
        $allowedGudangs = $user ? $user->getAllowedGudangList() : collect();

        $allGudangs = MstGudang::where('deleted_st', false)
            ->where('active_st', true)
            ->orderBy('gudang_nm')
            ->get();

        $suggestedNo = $this->codeGenerator->generateTransferNo();
        [$canViewHarga, $canViewNilai] = $this->getStokVisibility();

        return view('gudang.transfer.create', compact('allowedGudangs', 'allGudangs', 'suggestedNo', 'canViewHarga', 'canViewNilai'));
    }

    /**
     * Simpan transaksi transfer antar-gudang
     */
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $request->validate([
            'transfer_no'      => ['nullable', 'string', 'max:50'],
            'transfer_tgl'     => ['required', 'date'],
            'gudang_asal_id'   => ['required', 'integer', 'exists:mst_gudang,gudang_id'],
            'gudang_tujuan_id' => ['required', 'integer', 'different:gudang_asal_id', 'exists:mst_gudang,gudang_id'],
            'no_surat_jalan'   => ['nullable', 'string', 'max:100'],
            'no_segel'         => ['nullable', 'string', 'max:60'],
            'sopir_nama'       => ['nullable', 'string', 'max:100'],
            'nopol_kendaraan'  => ['nullable', 'string', 'max:50'],
            'catatan_txt'      => ['nullable', 'string', 'max:1000'],
            'is_transit'       => ['nullable', 'boolean'],
            'items'            => ['required', 'array', 'min:1'],
            'items.*.barang_id'=> ['required', 'integer', 'exists:mst_barang,barang_id'],
            'items.*.batch_no' => ['required', 'string', 'max:100'],
            'items.*.grade_cd' => ['nullable', 'string', 'max:20'],
            'items.*.qty_transfer' => ['required', 'numeric', 'min:0.0001'],
            'items.*.catatan_txt'  => ['nullable', 'string', 'max:255'],
        ], [
            'gudang_asal_id.required'     => 'Gudang asal wajib dipilih.',
            'gudang_tujuan_id.required'   => 'Gudang tujuan wajib dipilih.',
            'gudang_tujuan_id.different'  => 'Gudang tujuan tidak boleh sama dengan gudang asal.',
            'items.required'              => 'Minimal harus ada 1 barang yang dipindahkan.',
            'items.*.qty_transfer.min'    => 'Kuantitas transfer harus lebih besar dari 0.',
        ]);

        try {
            $user = Auth::user();
            if ($user && !$user->canAccessGudang((int) $request->input('gudang_asal_id'))) {
                $msg = 'Anda tidak memiliki hak akses ke gudang asal yang dipilih.';
                if ($request->wantsJson()) {
                    return response()->json(['status' => 'error', 'message' => $msg], 403);
                }
                return redirect()->back()->withInput()->with('error', $msg);
            }

            $payload = $request->all();
            $payload['is_transit'] = $request->boolean('is_transit');
            $transfer = $this->transferService->storeTransfer($payload, $user);

            $msg = $transfer->isInTransit()
                ? "Transfer Antar-Gudang '{$transfer->transfer_no}' berhasil dikirim (IN_TRANSIT). Stok gudang asal telah berkurang dan menunggu konfirmasi penerimaan di gudang tujuan."
                : "Transfer Antar-Gudang '{$transfer->transfer_no}' berhasil dibukukan. Stok gudang asal berkurang dan stok gudang tujuan telah bertambah.";

            if ($request->wantsJson()) {
                return response()->json([
                    'status'  => 'success',
                    'message' => $msg,
                    'data'    => $transfer,
                ], 201);
            }

            return redirect()
                ->route('gudang.transfer.show', $transfer->transfer_id)
                ->with('success', $msg);
        } catch (Exception $e) {
            if ($request->wantsJson()) {
                return response()->json([
                    'status'  => 'error',
                    'message' => $e->getMessage(),
                ], 422);
            }

            return redirect()
                ->back()
                ->withInput()
                ->with('error', 'Gagal memproses transfer: ' . $e->getMessage());
        }
    }

    /**
     * Tampilkan detail dokumen transfer & surat jalan (Halaman Penuh atau JSON untuk Popup Modal)
     */
    public function show(Request $request, int $id): View|JsonResponse
    {
        $transfer = $this->transferService->getById($id);
        $user = Auth::user();
        if ($user && !$user->canAccessGudang((int) $transfer->gudang_asal_id) && !$user->canAccessGudang((int) $transfer->gudang_tujuan_id)) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'status'  => 'error',
                    'message' => 'Anda tidak memiliki hak akses ke gudang pada dokumen transfer ini.',
                ], 403);
            }
            abort(403, 'Anda tidak memiliki hak akses ke gudang pada dokumen transfer ini.');
        }

        $relatedJurnals = DatJurnalHdr::where('deleted_st', false)
            ->where(function ($q) use ($transfer) {
                $q->where('ref_no', $transfer->transfer_no);
                if (!empty($transfer->jurnal_id)) {
                    $q->orWhere('jurnal_id', $transfer->jurnal_id);
                }
            })
            ->orderByDesc('jurnal_id')
            ->get();

        [$canViewHarga, $canViewNilai] = $this->getStokVisibility();

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'status' => 'success',
                'data'   => $this->buildTransferDetailPayload($transfer, $relatedJurnals, $user, $canViewHarga, $canViewNilai),
            ]);
        }

        return view('gudang.transfer.show', compact('transfer', 'relatedJurnals', 'canViewHarga', 'canViewNilai'));
    }

    /**
     * Ambil flag visibilitas harga satuan dan nilai persediaan untuk user aktif.
     */
    protected function getStokVisibility(): array
    {
        $user = Auth::user();
        return [
            (bool) ($user && $user->canViewStokHarga()),
            (bool) ($user && $user->canViewStokNilai()),
        ];
    }

    /**
     * Bangun payload JSON terstruktur untuk popup detail transfer & audit trail
     */
    protected function buildTransferDetailPayload(DatTransferHdr $transfer, $relatedJurnals, $user, bool $canViewHarga = false, bool $canViewNilai = false): array
    {
        $statusMeta = $this->resolveTransferStatusMeta($transfer);
        $voidAudit = $transfer->void_audit_info;

        $canReceive = $transfer->isInTransit()
            && (!$user || $user->canAccessGudang((int) $transfer->gudang_tujuan_id));

        $canReturn = $transfer->tipe_transfer === 'PINJAMAN'
            && in_array($transfer->loan_status_st, ['DIPINJAMKAN', 'DIKEMBALIKAN_SEBAGIAN'], true)
            && ($user?->isSuperAdmin() || $user?->canAccessGudang((int) $transfer->gudang_tujuan_id));

        $canVoid = ($transfer->isPosted() || $transfer->isInTransit())
            && ($user?->canVoidTransfer() ?? false);

        $items = $transfer->details->map(function ($dtl) use ($canViewHarga, $canViewNilai) {
            return [
                'transfer_dtl_id' => $dtl->transfer_dtl_id,
                'barang_id'       => $dtl->barang_id,
                'barang_cd'       => $dtl->barang?->barang_cd ?? '-',
                'barang_nm'       => $dtl->barang?->barang_nm ?? '-',
                'batch_no'        => $dtl->batch_no,
                'grade_cd'        => $dtl->grade_cd ?: 'NON-GRADE',
                'expired_tgl'     => $dtl->expired_tgl ? $dtl->expired_tgl->format('d/m/Y') : '-',
                'satuan_nm'       => $dtl->barang?->satuanDasar?->satuan_nm ?? 'Unit',
                'qty_transfer'    => (float) $dtl->qty_transfer,
                'qty_terima'      => $dtl->qty_terima !== null ? (float) $dtl->qty_terima : null,
                'qty_selisih'     => (float) ($dtl->qty_selisih ?? 0),
                'qty_dikembalikan'=> (float) ($dtl->qty_dikembalikan ?? 0),
                'harga_satuan'    => $canViewHarga ? (float) $dtl->harga_satuan : null,
                'total_harga'     => $canViewNilai ? (float) $dtl->total_harga : null,
                'catatan_txt'     => $dtl->catatan_txt,
            ];
        })->values();

        $loanProgress = null;
        if ($transfer->tipe_transfer === 'PINJAMAN') {
            $totalNilaiPinjam = (float) ($transfer->total_nilai_pinjaman ?? 0);
            $totalNilaiKembali = (float) ($transfer->total_nilai_dikembalikan ?? 0);
            $totalQtyKirim = (float) $transfer->details->sum(fn($d) => $d->qty_terima !== null ? (float) $d->qty_terima : (float) $d->qty_transfer);
            $totalQtyKembali = (float) $transfer->details->sum(fn($d) => (float) ($d->qty_dikembalikan ?? 0));

            $loanTone = match ($transfer->loan_status_st) {
                'DIKEMBALIKAN_LUNAS'    => 'green',
                'DIKEMBALIKAN_SEBAGIAN' => 'blue',
                'NONE'                  => 'amber',
                default                 => 'amber',
            };
            $loanLabel = match ($transfer->loan_status_st) {
                'DIKEMBALIKAN_LUNAS'    => 'Kembali Lunas',
                'DIKEMBALIKAN_SEBAGIAN' => 'Kembali Sebagian',
                'DIPINJAMKAN'           => 'Dipinjamkan',
                'NONE'                  => $transfer->isInTransit() ? 'Menunggu Konfirmasi Terima' : 'Belum Dipinjamkan',
                default                 => $transfer->loan_status_st ?: 'Dipinjamkan',
            };

            $riwayatPengembalian = $transfer->pengembalianList->map(function ($ret) use ($canViewNilai) {
                $retMeta = $this->resolveTransferStatusMeta($ret);
                return [
                    'transfer_id'   => $ret->transfer_id,
                    'transfer_no'   => $ret->transfer_no,
                    'transfer_tgl'  => $ret->transfer_tgl ? $ret->transfer_tgl->format('d/m/Y') : '-',
                    'return_mode'   => $ret->return_mode ?? '-',
                    'gudang_asal'   => $ret->gudangAsal?->gudang_nm ?? '-',
                    'gudang_tujuan' => $ret->gudangTujuan?->gudang_nm ?? '-',
                    'total_qty'     => (float) $ret->total_qty,
                    'total_nilai'   => $canViewNilai ? (float) $ret->total_nilai : null,
                    'status_label'  => $retMeta['status_label'],
                    'status_tone'   => $retMeta['status_tone'],
                    'show_url'      => route('gudang.transfer.show', $ret->transfer_id),
                ];
            })->values();

            $loanProgress = [
                'loan_status_st'           => $transfer->loan_status_st,
                'loan_status_label'        => $loanLabel,
                'loan_status_tone'         => $loanTone,
                'total_nilai_pinjaman'     => $canViewNilai ? $totalNilaiPinjam : null,
                'total_nilai_dikembalikan' => $canViewNilai ? $totalNilaiKembali : null,
                'sisa_nilai_pinjaman'      => $canViewNilai ? max(0, $totalNilaiPinjam - $totalNilaiKembali) : null,
                'total_qty_pinjam'         => $totalQtyKirim,
                'total_qty_dikembalikan'   => $totalQtyKembali,
                'riwayat_pengembalian'     => $riwayatPengembalian,
            ];
        }

        $jurnals = $relatedJurnals->map(function ($j) use ($canViewNilai) {
            return [
                'jurnal_id'   => $j->jurnal_id,
                'jurnal_no'   => $j->jurnal_no,
                'tgl_jurnal'  => $j->tgl_jurnal ? $j->tgl_jurnal->format('d/m/Y') : '-',
                'keterangan'  => $j->keterangan ?? '-',
                'total_debet' => $canViewNilai ? (float) ($j->total_debet ?? 0) : null,
                'total_kredit'=> $canViewNilai ? (float) ($j->total_kredit ?? 0) : null,
                'show_url'    => route('keuangan.jurnal.show', $j->jurnal_id),
            ];
        })->values();

        return [
            'header' => [
                'transfer_id'            => $transfer->transfer_id,
                'transfer_no'            => $transfer->transfer_no,
                'transfer_tgl'           => $transfer->transfer_tgl ? $transfer->transfer_tgl->format('d/m/Y') : '-',
                'transfer_tgl_long'      => $transfer->transfer_tgl ? $transfer->transfer_tgl->locale('id')->isoFormat('dddd, D MMMM Y') : '-',
                'gudang_asal'            => [
                    'gudang_id' => $transfer->gudangAsal?->gudang_id,
                    'gudang_cd' => $transfer->gudangAsal?->gudang_cd ?? '-',
                    'gudang_nm' => $transfer->gudangAsal?->gudang_nm ?? '-',
                    'entity_cd' => $transfer->gudangAsal?->entity_cd ?? '-',
                ],
                'gudang_tujuan'          => [
                    'gudang_id' => $transfer->gudangTujuan?->gudang_id,
                    'gudang_cd' => $transfer->gudangTujuan?->gudang_cd ?? '-',
                    'gudang_nm' => $transfer->gudangTujuan?->gudang_nm ?? '-',
                    'entity_cd' => $transfer->gudangTujuan?->entity_cd ?? '-',
                ],
                'no_surat_jalan'         => $transfer->no_surat_jalan ?: '-',
                'no_segel'               => $transfer->no_segel ?: '-',
                'sopir_nama'             => $transfer->sopir_nama ?: '-',
                'nopol_kendaraan'        => $transfer->nopol_kendaraan ?: '-',
                'catatan_txt'            => $transfer->catatan_txt ?: '-',
                'status_st'              => $transfer->status_st,
                'tipe_transfer'          => $transfer->tipe_transfer ?? 'INTERNAL',
                'loan_status_st'         => $transfer->loan_status_st ?? 'NONE',
                'return_mode'            => $transfer->return_mode,
                'total_qty'              => (float) $transfer->total_qty,
                'total_nilai'            => $canViewNilai ? (float) $transfer->total_nilai : null,
                'parent_pinjaman'        => $transfer->parentPinjaman ? [
                    'transfer_id' => $transfer->parentPinjaman->transfer_id,
                    'transfer_no' => $transfer->parentPinjaman->transfer_no,
                    'show_url'    => route('gudang.transfer.show', $transfer->parentPinjaman->transfer_id),
                ] : null,
                'show_url'               => route('gudang.transfer.show', $transfer->transfer_id),
                'pdf_url'                => route('gudang.transfer.pdf', $transfer->transfer_id),
            ],
            'status'        => $statusMeta,
            'items'         => $items,
            'loan_progress' => $loanProgress,
            'jurnals'       => $jurnals,
            'audit_trail'   => [
                'created' => [
                    'by' => $transfer->creator_name,
                    'at' => $transfer->created_at ? $transfer->created_at->format('d/m/Y H:i') : '-',
                ],
                'received' => [
                    'is_completed' => !empty($transfer->received_at) || !empty($transfer->received_by),
                    'by'           => $transfer->receiver_name,
                    'at'           => $transfer->received_at ? $transfer->received_at->format('d/m/Y H:i') : '-',
                    'notes'        => $transfer->receive_notes ?: '-',
                ],
                'voided' => $voidAudit,
            ],
            'permissions'   => [
                'can_receive'    => $canReceive,
                'can_return'     => $canReturn,
                'can_void'       => $canVoid,
                'can_view_harga' => $canViewHarga,
                'can_view_nilai' => $canViewNilai,
            ],
        ];
    }

    /**
     * Resolusi label status 2-tier bahasa Indonesia (selaras dengan status-badge.blade.php)
     */
    protected function resolveTransferStatusMeta(DatTransferHdr $row): array
    {
        $statusTone = 'green';
        $statusLabel = 'Diterima';
        $subTone = 'green';
        $subLabel = 'Selesai';

        if ($row->isVoid() || $row->status_st === 'VOID') {
            $statusTone = 'red';
            $statusLabel = 'Dibatalkan';
            $subTone = 'red';
            $subLabel = 'Transaksi Batal';
        } elseif ($row->isInTransit() || $row->status_st === 'IN_TRANSIT') {
            $statusTone = 'amber';
            $statusLabel = 'Dalam Perjalanan';
            $subTone = 'amber';
            $subLabel = match ($row->tipe_transfer) {
                'PINJAMAN'     => 'Menunggu Terima',
                'PENGEMBALIAN' => 'Pengembalian',
                default        => 'Menunggu Konfirmasi',
            };
        } elseif ($row->tipe_transfer === 'PINJAMAN') {
            switch ($row->loan_status_st) {
                case 'DIPINJAMKAN':
                    $statusTone = 'amber';
                    $statusLabel = 'Dipinjamkan';
                    $subTone = 'green';
                    $subLabel = 'Diterima';
                    break;
                case 'DIKEMBALIKAN_SEBAGIAN':
                    $statusTone = 'blue';
                    $statusLabel = 'Kembali Sebagian';
                    $subTone = 'amber';
                    $subLabel = 'Sisa Pinjaman';
                    break;
                case 'DIKEMBALIKAN_LUNAS':
                    $statusTone = 'green';
                    $statusLabel = 'Kembali Lunas';
                    $subTone = 'green';
                    $subLabel = 'Selesai';
                    break;
            }
        } elseif ($row->tipe_transfer === 'PENGEMBALIAN') {
            $statusTone = 'green';
            $statusLabel = 'Diterima';
            $subTone = 'green';
            $subLabel = 'Pengembalian Selesai';
        }

        return [
            'status_tone'  => $statusTone,
            'status_label' => $statusLabel,
            'sub_tone'     => $subTone,
            'sub_label'    => $subLabel,
        ];
    }

    /**
     * Batalkan (VOID) dokumen transfer antar-gudang
     */
    public function void(Request $request, int $id): RedirectResponse|JsonResponse
    {
        $request->validate([
            'alasan_void' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'alasan_void.required' => 'Alasan pembatalan (VOID) wajib diisi.',
            'alasan_void.min'      => 'Alasan pembatalan minimal 5 karakter.',
        ]);

        try {
            $user = Auth::user();
            $existingTransfer = $this->transferService->getById($id);
            if ($user && !$user->canAccessGudang((int) $existingTransfer->gudang_asal_id) && !$user->canAccessGudang((int) $existingTransfer->gudang_tujuan_id)) {
                $msg = 'Anda tidak memiliki hak akses untuk membatalkan transfer di gudang ini.';
                if ($request->wantsJson()) {
                    return response()->json(['status' => 'error', 'message' => $msg], 403);
                }
                return redirect()->back()->with('error', $msg);
            }

            $transfer = $this->transferService->voidTransfer($id, $request->input('alasan_void'), $user);

            $msg = "Dokumen transfer '{$transfer->transfer_no}' berhasil dibatalkan (VOID). Mutasi stok telah dikembalikan ke kondisi semula.";

            if ($request->wantsJson()) {
                return response()->json([
                    'status'  => 'success',
                    'message' => $msg,
                ]);
            }

            return redirect()
                ->route('gudang.transfer.show', $transfer->transfer_id)
                ->with('success', $msg);
        } catch (Exception $e) {
            if ($request->wantsJson()) {
                return response()->json([
                    'status'  => 'error',
                    'message' => $e->getMessage(),
                ], 422);
            }

            return redirect()
                ->back()
                ->with('error', 'Gagal membatalkan transfer: ' . $e->getMessage());
        }
    }

    /**
     * AJAX: Ambil daftar batch yang tersedia di gudang asal
     */
    public function getBatches(Request $request): JsonResponse
    {
        $gudangId = (int) $request->input('gudang_id');
        $barangId = $request->input('barang_id') ? (int) $request->input('barang_id') : null;
        $tujuanGudangId = $request->input('tujuan_gudang_id') ? (int) $request->input('tujuan_gudang_id') : null;
        $isCrossEntity = $request->boolean('is_cross_entity');

        if (!$gudangId) {
            return response()->json(['status' => 'error', 'message' => 'Gudang ID wajib diisi.'], 400);
        }

        $user = Auth::user();
        if ($user && !$user->canAccessGudang($gudangId)) {
            return response()->json(['status' => 'error', 'message' => 'Anda tidak memiliki hak akses ke gudang yang dipilih.'], 403);
        }

        if ($tujuanGudangId) {
            $gudangAsal = MstGudang::find($gudangId);
            $gudangTujuan = MstGudang::find($tujuanGudangId);
            if ($gudangAsal && $gudangTujuan) {
                $entityAsal = strtoupper(trim((string) $gudangAsal->entity_cd));
                $entityTujuan = strtoupper(trim((string) $gudangTujuan->entity_cd));
                if ($entityAsal !== '' && $entityTujuan !== '') {
                    $isCrossEntity = ($entityAsal !== $entityTujuan);
                }
            }
        }

        $batches = $this->transferService->getAvailableStockBatches($gudangId, $barangId);
        [$canViewHarga, $canViewNilai] = $this->getStokVisibility();

        if (!$canViewHarga) {
            $batches = collect($batches)->map(function ($batch) {
                $arr = is_array($batch) ? $batch : $batch->toArray();
                unset($arr['harga_satuan']);
                return $arr;
            })->values();
        }

        return response()->json([
            'status'          => 'success',
            'is_cross_entity' => $isCrossEntity,
            'permissions'     => [
                'can_view_harga' => $canViewHarga,
                'can_view_nilai' => $canViewNilai,
            ],
            'data'            => $batches,
        ]);
    }

    /**
     * Konfirmasi penerimaan barang transfer di gudang tujuan (IN_TRANSIT -> COMPLETED)
     */
    public function receive(Request $request, int $id): RedirectResponse|JsonResponse
    {
        $request->validate([
            'receive_notes'      => ['nullable', 'string', 'max:500'],
            'items'              => ['nullable', 'array'],
            'items.*.qty_terima' => ['required_with:items', 'numeric', 'min:0'],
        ]);

        try {
            $user = Auth::user();
            $existingTransfer = $this->transferService->getById($id);

            if ($user && !$user->canAccessGudang((int) $existingTransfer->gudang_tujuan_id)) {
                $msg = 'Anda tidak memiliki hak akses ke gudang tujuan untuk mengonfirmasi penerimaan barang ini.';
                if ($request->wantsJson()) {
                    return response()->json(['status' => 'error', 'message' => $msg], 403);
                }
                return redirect()->back()->with('error', $msg);
            }

            $transfer = $this->transferService->receiveTransfer(
                $id,
                $request->input('receive_notes'),
                $user,
                $request->input('items', [])
            );
            $msg = $transfer->tipe_transfer === 'PENGEMBALIAN'
                ? "Penerimaan pengembalian pinjaman '{$transfer->transfer_no}' berhasil dikonfirmasi. Stok di gudang pemilik telah bertambah dan progres pinjaman diperbarui."
                : "Penerimaan transfer '{$transfer->transfer_no}' berhasil dikonfirmasi. Stok di gudang tujuan telah bertambah.";

            if ($request->wantsJson()) {
                return response()->json([
                    'status'  => 'success',
                    'message' => $msg,
                    'data'    => $transfer,
                ]);
            }

            return redirect()
                ->route('gudang.transfer.show', $transfer->transfer_id)
                ->with('success', $msg);
        } catch (Exception $e) {
            if ($request->wantsJson()) {
                return response()->json([
                    'status'  => 'error',
                    'message' => $e->getMessage(),
                ], 422);
            }

            return redirect()
                ->back()
                ->with('error', 'Gagal mengonfirmasi penerimaan transfer: ' . $e->getMessage());
        }
    }

    /**
     * AJAX: Ambil data formulir pengembalian pinjaman lintas entitas
     */
    public function returnData(int $id): JsonResponse
    {
        try {
            $data = $this->transferService->getReturnFormData($id);
            $user = Auth::user();
            $gudangPeminjamId = (int) ($data['pinjaman']['gudang_tujuan_id'] ?? 0);
            $gudangPemilikId = (int) ($data['pinjaman']['gudang_asal_id'] ?? 0);

            if ($user && !$user->isSuperAdmin() && !$user->canAccessGudang($gudangPeminjamId) && !$user->canAccessGudang($gudangPemilikId)) {
                return response()->json([
                    'status'  => 'error',
                    'message' => 'Anda tidak memiliki hak akses ke dokumen pinjaman ini.',
                ], 403);
            }

            [$canViewHarga, $canViewNilai] = $this->getStokVisibility();

            if (!$canViewNilai && isset($data['pinjaman']) && is_array($data['pinjaman'])) {
                $data['pinjaman']['total_nilai_pinjaman'] = null;
                $data['pinjaman']['total_nilai_dikembalikan'] = null;
                $data['pinjaman']['nilai_in_transit'] = null;
                $data['pinjaman']['sisa_nilai_pinjaman'] = null;
            }

            if ((!$canViewHarga || !$canViewNilai) && isset($data['items']) && is_iterable($data['items'])) {
                $data['items'] = collect($data['items'])->map(function ($item) use ($canViewHarga, $canViewNilai) {
                    $arr = is_array($item) ? $item : (array) $item;
                    if (!$canViewHarga) {
                        $arr['harga_satuan'] = null;
                    }
                    if (!$canViewNilai) {
                        $arr['sisa_nilai'] = null;
                    }
                    return $arr;
                })->values()->all();
            }

            if (!$canViewHarga && isset($data['available_batches']) && is_iterable($data['available_batches'])) {
                $data['available_batches'] = collect($data['available_batches'])->map(function ($batch) {
                    $arr = is_array($batch) ? $batch : $batch->toArray();
                    unset($arr['harga_satuan']);
                    return $arr;
                })->values()->all();
            }

            $data['permissions'] = [
                'can_view_harga' => $canViewHarga,
                'can_view_nilai' => $canViewNilai,
            ];

            return response()->json([
                'status'      => 'success',
                'permissions' => $data['permissions'],
                'data'        => $data,
            ]);
        } catch (Exception $e) {
            return response()->json([
                'status'  => 'error',
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Simpan transaksi pengembalian barang pinjaman lintas entitas
     */
    public function storeReturn(Request $request, int $id): RedirectResponse|JsonResponse
    {
        $request->validate([
            'return_mode'          => ['required', 'in:SAME_ITEM,DIFF_ITEM'],
            'transfer_tgl'         => ['nullable', 'date'],
            'no_surat_jalan'       => ['nullable', 'string', 'max:100'],
            'no_segel'             => ['nullable', 'string', 'max:60'],
            'sopir_nama'           => ['nullable', 'string', 'max:100'],
            'nopol_kendaraan'      => ['nullable', 'string', 'max:50'],
            'catatan_txt'          => ['nullable', 'string', 'max:1000'],
            'items'                => ['required', 'array', 'min:1'],
            'items.*.barang_id'    => ['required', 'integer', 'exists:mst_barang,barang_id'],
            'items.*.batch_no'     => ['required', 'string', 'max:100'],
            'items.*.grade_cd'     => ['nullable', 'string', 'max:20'],
            'items.*.qty_return'   => ['required', 'numeric', 'min:0.0001'],
            'items.*.catatan_txt'  => ['nullable', 'string', 'max:255'],
        ], [
            'return_mode.required'       => 'Mode pengembalian wajib dipilih.',
            'return_mode.in'             => 'Mode pengembalian harus SAME_ITEM atau DIFF_ITEM.',
            'items.required'             => 'Minimal harus ada 1 barang yang dikembalikan.',
            'items.*.qty_return.min'     => 'Kuantitas pengembalian harus lebih besar dari 0.',
        ]);

        try {
            $user = Auth::user();
            $returnTransfer = $this->transferService->storeLoanReturn($id, $request->all(), $user);
            $msg = "Pengembalian pinjaman '{$returnTransfer->transfer_no}' berhasil dikirim (IN_TRANSIT). Stok gudang peminjam telah berkurang dan menunggu konfirmasi penerimaan dari gudang pemilik.";

            if ($request->wantsJson()) {
                return response()->json([
                    'status'  => 'success',
                    'message' => $msg,
                    'data'    => $returnTransfer,
                ], 201);
            }

            return redirect()
                ->route('gudang.transfer.show', $returnTransfer->transfer_id)
                ->with('success', $msg);
        } catch (Exception $e) {
            if ($request->wantsJson()) {
                return response()->json([
                    'status'  => 'error',
                    'message' => $e->getMessage(),
                ], 422);
            }

            return redirect()
                ->back()
                ->withInput()
                ->with('error', 'Gagal memproses pengembalian pinjaman: ' . $e->getMessage());
        }
    }

    /**
     * Cetak Surat Jalan Transfer Antar-Gudang (PDF)
     */
    public function pdf(int $id)
    {
        $transfer = $this->transferService->getById($id);
        $user = Auth::user();
        if ($user && !$user->canAccessGudang((int) $transfer->gudang_asal_id) && !$user->canAccessGudang((int) $transfer->gudang_tujuan_id)) {
            abort(403, 'Anda tidak memiliki hak akses ke gudang pada dokumen transfer ini.');
        }

        $pdf = Pdf::loadView('gudang.transfer.pdf_surat_jalan', compact('transfer'))
            ->setPaper('a4', 'portrait');

        return $pdf->stream("Surat-Jalan-{$transfer->transfer_no}.pdf");
    }
}

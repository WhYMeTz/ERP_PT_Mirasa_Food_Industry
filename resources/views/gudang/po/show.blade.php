@extends('layouts.app')

@section('title', 'Detail Purchase Order ' . $po->po_no . ' - ERP PT Mirasa')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/gudang/po/po-show.css') }}?v={{ file_exists(public_path('css/gudang/po/po-show.css')) ? filemtime(public_path('css/gudang/po/po-show.css')) : time() }}">
@endpush

@section('content')
@php
    $canEdit = (Auth::user()?->isSuperAdmin() || Auth::user()?->canEditPo())
        && (!in_array($po->status_cd, ['COMPLETED', 'CLOSED', 'CANCELLED']) || Auth::user()?->isSuperAdmin());
    $canDelete = (Auth::user()?->isSuperAdmin() || Auth::user()?->canDeletePo())
        && ($po->details->sum('terima_qty') == 0 || Auth::user()?->isSuperAdmin());

    $sendSupplierPayload = [
        'po_id' => $po->po_id,
        'po_no' => $po->po_no,
        'supplier_nm' => $po->supplier?->supplier_nm ?? '-',
        'supplier_email' => $po->supplier?->email ?? ($po->supplier_email_sent ?? ''),
        'default_cc' => '',
        'default_notes' => $po->supplier_email_notes ?? '',
    ];

    $qcInfo = $po->qc_status_info;

    $totalPesan = (float) $po->details->sum('pesan_qty');
    $totalTerima = (float) $po->details->sum('terima_qty');
    $pct = $totalPesan > 0 ? round(($totalTerima / $totalPesan) * 100, 1) : 0;
    $totalSisa = (float) $po->total_sisa_qty;

    $totalSubtotalItems = (float) $po->details->sum(function ($d) {
        $subTagihan = (float) ($d->subtotal_tagihan ?? 0);
        $subNominal = (float) ($d->subtotal_nominal ?? 0);
        $subNetto = (float) ($d->subtotal_netto ?? 0);
        $calc = (float) $d->pesan_qty * (float) $d->harga_nominal;
        return $subTagihan > 0 ? $subTagihan : ($subNominal > 0 ? $subNominal : ($subNetto > 0 ? $subNetto : $calc));
    });

    $totalTagihanHdr = (float) ($po->total_tagihan ?? 0);
    $totalNominalHdr = (float) ($po->total_nominal ?? 0);
    $displayTotalPO = $totalTagihanHdr > 0
        ? $totalTagihanHdr
        : ($totalNominalHdr > 0 ? $totalNominalHdr : $totalSubtotalItems);

    $isLateEta = $po->tgl_estimasi_datang
        && !in_array($po->status_cd, ['COMPLETED', 'CLOSED', 'CANCELLED'])
        && $totalSisa > 0
        && \Carbon\Carbon::parse($po->tgl_estimasi_datang)->endOfDay()->lt(now());

    $formatQty = static function ($qty): string {
        $val = (float) $qty;
        return fmod($val, 1.0) === 0.0
            ? number_format($val, 0, ',', '.')
            : number_format($val, 2, ',', '.');
    };

    $canViewRetur = Auth::user()?->canAccessRetur() || Auth::user()?->canDo('retur_view');

    $returQtyByPodtl = [];
    $returQtyByBarangFallback = [];
    foreach ($po->returs as $returHdr) {
        foreach ($returHdr->details as $returDtl) {
            $qtyRetur = (float) ($returDtl->retur_qty ?? 0);
            if ($qtyRetur <= 0) {
                continue;
            }
            if (!empty($returDtl->podtl_id)) {
                $podtlKey = (int) $returDtl->podtl_id;
                $returQtyByPodtl[$podtlKey] = ($returQtyByPodtl[$podtlKey] ?? 0.0) + $qtyRetur;
            } elseif (!empty($returDtl->barang_id)) {
                $barangKey = (int) $returDtl->barang_id;
                $returQtyByBarangFallback[$barangKey] = ($returQtyByBarangFallback[$barangKey] ?? 0.0) + $qtyRetur;
            }
        }
    }
@endphp

<div class="po-show-wrapper">

    {{-- 1. BREADCRUMB --}}
    <nav class="po-breadcrumb no-print" aria-label="Breadcrumb">
        <a href="{{ route('gudang.po.index') }}">Pengadaan &amp; Logistik</a>
        <span class="breadcrumb-separator">/</span>
        <a href="{{ route('gudang.po.index') }}">Purchase Order</a>
        <span class="breadcrumb-separator">/</span>
        <span class="breadcrumb-current">{{ $po->po_no }}</span>
    </nav>

    {{-- 2. HEADER BAR --}}
    <div class="po-header-bar no-print">
        <div class="po-header-info">
            <div class="po-header-title">
                <a href="{{ route('gudang.po.index') }}"
                   class="po-back-link"
                   aria-label="Kembali ke daftar purchase order"
                   title="Kembali ke Daftar PO">
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                    </svg>
                </a>

                <h1>{{ $po->po_no }}</h1>

                <div class="po-header-pills">
                    {{-- Status PO Pill --}}
                    @if ($po->status_cd == 'PENDING_APPROVAL')
                        <span class="po-badge po-badge-pending">Menunggu Approval</span>
                    @elseif ($po->status_cd == 'REVISION')
                        <span class="po-badge po-badge-revision">Perlu Revisi</span>
                    @elseif ($po->status_cd == 'REJECTED')
                        <span class="po-badge po-badge-rejected">Ditolak</span>
                    @elseif ($po->status_cd == 'COMPLETED')
                        @if (!empty($po->closed_at))
                            <span class="po-badge po-badge-completed">Selesai (Batal Sisa {{ $po->persentase_terima }}%)</span>
                        @elseif ($po->isOverPo())
                            <span class="po-badge po-badge-over" title="Penerimaan melebihi pesanan sebesar +{{ number_format($po->over_po_diff_qty, 2, ',', '.') }} ({{ $po->persentase_terima }}%)">
                                Selesai (Over PO {{ $po->persentase_terima }}%)
                            </span>
                        @else
                            <span class="po-badge po-badge-completed">Selesai (100%)</span>
                        @endif
                    @elseif ($po->status_cd == 'PARTIAL')
                        <span class="po-badge po-badge-partial">Sebagian ({{ $po->persentase_terima }}%)</span>
                    @elseif ($po->status_cd == 'CLOSED')
                        <span class="po-badge po-badge-completed">Selesai (Batal Sisa {{ $po->persentase_terima }}%)</span>
                    @elseif (in_array($po->status_cd, ['APPROVED', 'OPEN']))
                        <span class="po-badge po-badge-approved">Disetujui</span>
                    @elseif ($po->status_cd == 'DRAFT')
                        <span class="po-badge po-badge-draft">Draft</span>
                    @else
                        <span class="po-badge po-badge-cancelled">Dibatalkan</span>
                    @endif

                    {{-- Status QC Pill (hanya bila relevan / sudah ada QC) --}}
                    @if ($qcInfo['tested'])
                        @php
                            $qcBadgeClass = 'po-badge-qc-ok';
                            if (str_contains(strtolower($qcInfo['label'] ?? ''), 'tolak')) {
                                $qcBadgeClass = 'po-badge-qc-fail';
                            } elseif (str_contains(strtolower($qcInfo['label'] ?? ''), 'parsial') || str_contains(strtolower($qcInfo['label'] ?? ''), 'syarat')) {
                                $qcBadgeClass = 'po-badge-qc-warn';
                            }
                        @endphp
                        <span class="po-badge {{ $qcBadgeClass }}" title="{{ $qcInfo['summary'] }}">
                            {{ $qcInfo['label'] }} ({{ $qcInfo['count'] }})
                        </span>
                    @endif

                    {{-- Revisi Pill --}}
                    @if ($po->is_ada_revisi)
                        <span class="po-badge po-badge-neutral" title="Telah direvisi {{ $po->total_revisi_count }}x">
                            Rev {{ $po->total_revisi_count }}
                        </span>
                    @endif

                    {{-- Retur Pill --}}
                    @if ($po->returs->isNotEmpty())
                        <span class="po-badge po-badge-neutral" title="Terdapat {{ $po->returs->count() }} dokumen retur pembelian aktif">
                            Ada Retur ({{ $po->returs->count() }})
                        </span>
                    @endif
                </div>
            </div>
        </div>

        <div class="po-header-actions">
            <button type="button" onclick="openAndPrintPoHaccp({{ $po->po_id }})" class="btn-pill-outline" title="Cetak Dokumen Purchase Order (HACCP)">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                <span>Cetak</span>
            </button>

            @if ($canEdit)
                <a href="{{ route('gudang.po.edit', $po->po_id) }}" class="btn-pill-outline" title="Edit Purchase Order">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                    <span>Edit PO</span>
                </a>
            @endif

            <div class="po-action-dropdown-wrap">
                <button type="button" class="btn-action-trigger" onclick="toggleShowActionMenu(event)">
                    <span>Menu Aksi</span>
                    <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                </button>

                <div id="showActionMenuDropdown" class="show-action-menu-dropdown" style="display: none;">
                    @if ($po->status_cd == 'PENDING_APPROVAL')
                        <form action="{{ route('gudang.po.resend_approval', $po->po_id) }}" method="POST" class="action-dropdown-form">
                            @csrf
                            <button type="submit" class="action-dropdown-item action-dropdown-item-amber" title="Kirim surat permohonan persetujuan ke email Atasan">
                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                                <span>Kirim Email Approval</span>
                            </button>
                        </form>
                        <div class="action-dropdown-divider"></div>
                    @endif

                    @if ($po->isApproved() || in_array($po->status_cd, ['APPROVED', 'OPEN', 'PARTIAL', 'COMPLETED']))
                        <button type="button" class="action-dropdown-item action-dropdown-item-sky" onclick="toggleShowActionMenu(event); openKirimSupplierModal({{ json_encode($sendSupplierPayload) }})">
                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/></svg>
                            <span>{{ $po->isSentToSupplier() ? 'Kirim Ulang ke Supplier' : 'Kirim ke Supplier' }}</span>
                        </button>
                        <div class="action-dropdown-divider"></div>
                    @endif

                    @if (in_array($po->status_cd, ['APPROVED', 'OPEN', 'PARTIAL']) && $po->total_sisa_qty > 0)
                        <a href="{{ route('gudang.terima.create', ['po_id' => $po->po_id]) }}" class="action-dropdown-item">
                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                            <span>Catat Terima Barang</span>
                        </a>
                    @endif

                    <button type="button" class="action-dropdown-item" onclick="openPoHaccpModal({{ $po->po_id }}); toggleShowActionMenu(event);">
                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        <span>Form HACCP</span>
                    </button>

                    <button type="button" class="action-dropdown-item" onclick="openAndPrintPoHaccp({{ $po->po_id }}); toggleShowActionMenu(event);">
                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                        <span>Cetak Dokumen</span>
                    </button>

                    <a href="{{ route('gudang.po.export-pdf', $po->po_id) }}" target="_blank" class="action-dropdown-item">
                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                        <span>Download PDF Resmi</span>
                    </a>

                    @if (!empty($po->closed_at))
                        <a href="{{ route('gudang.po.berita_acara', $po->po_id) }}" target="_blank" class="action-dropdown-item action-dropdown-item-danger">
                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                            <span>Berita Acara</span>
                        </a>
                    @endif

                    @if ($po->returs->isNotEmpty() && Auth::user()?->canAccessRetur())
                        @if ($po->returs->count() === 1)
                            @php $firstRetur = $po->returs->first(); @endphp
                            <a href="{{ route('gudang.retur.berita_acara', $firstRetur->retur_id) }}" target="_blank" class="action-dropdown-item" title="Berita Acara Retur ({{ $firstRetur->retur_no }})">
                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                <span>Berita Acara Retur</span>
                            </a>
                        @else
                            @foreach ($po->returs as $retur)
                                <a href="{{ route('gudang.retur.berita_acara', $retur->retur_id) }}" target="_blank" class="action-dropdown-item">
                                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                    <span>Berita Acara Retur ({{ $retur->retur_no }})</span>
                                </a>
                            @endforeach
                        @endif
                    @endif

                    @if ($canEdit)
                        <a href="{{ route('gudang.po.edit', $po->po_id) }}" class="action-dropdown-item">
                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                            <span>Edit PO</span>
                        </a>
                    @endif

                    @if ($po->status_cd == 'PARTIAL' && $po->total_sisa_qty > 0)
                        <button type="button" class="action-dropdown-item danger-item action-dropdown-item-danger" onclick="openBatalkanSisaModal({{ json_encode([
                            'po_id' => $po->po_id,
                            'po_no' => $po->po_no,
                            'supplier_nm' => $po->supplier?->supplier_nm ?? '-',
                            'total_pesan' => (float) $po->details->sum('pesan_qty'),
                            'total_terima' => (float) $po->details->sum('terima_qty'),
                            'total_sisa' => (float) $po->total_sisa_qty,
                            'url' => route('gudang.po.force_close', $po->po_id),
                        ]) }}); toggleShowActionMenu(event);">
                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            <span>Batalkan Sisa</span>
                        </button>
                    @endif

                    @if (in_array($po->status_cd, ['DRAFT', 'APPROVED', 'OPEN', 'PENDING_APPROVAL']) && $po->details->sum('terima_qty') == 0)
                        <div class="action-dropdown-divider"></div>
                        <button type="button" class="action-dropdown-item danger-item" onclick="toggleShowActionMenu(event); openCancelPoModal();">
                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/></svg>
                            <span>Batalkan PO</span>
                        </button>
                    @endif

                    @if ($canDelete)
                        <div class="action-dropdown-divider"></div>
                        <button type="button" class="action-dropdown-item danger-item" onclick="toggleShowActionMenu(event); openDeletePoModal();">
                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                            <span>Hapus PO</span>
                        </button>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- 2b. PROGRESS TRACKER BAR 4-TAHAP --}}
    @php
        $isTerminatedTracker = in_array($po->status_cd, ['CANCELLED', 'REJECTED'], true);
        $cancelReasonTracker = '';
        if ($po->status_cd === 'CANCELLED' && !empty($po->catatan_txt)) {
            if (preg_match('/Dibatalkan:\s*(.+)$/is', (string) $po->catatan_txt, $mCancel)) {
                $cancelReasonTracker = trim($mCancel[1]);
            } else {
                $cancelReasonTracker = trim((string) $po->catatan_txt);
            }
        }
    @endphp
    <div class="po-progress-tracker-wrap no-print">
        @if ($isTerminatedTracker)
            @php
                $isCancelled = $po->status_cd === 'CANCELLED';
                $termTitle = $isCancelled ? 'Purchase Order Dibatalkan' : 'Ditolak Atasan';
                $termReason = $isCancelled ? $cancelReasonTracker : ($po->reject_reason ?? '');
                $termMetaParts = [];
                if (!$isCancelled && !empty($po->rejected_by)) {
                    $termMetaParts[] = 'Oleh ' . $po->rejected_by;
                }
                if (!$isCancelled && !empty($po->rejected_at)) {
                    $termMetaParts[] = \Carbon\Carbon::parse($po->rejected_at)->locale('id')->translatedFormat('d M Y');
                }
            @endphp
            <div class="po-tracker-terminated">
                <div class="po-tracker-term-icon">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </div>
                <div class="po-tracker-term-body">
                    <div class="po-tracker-term-title">{{ $termTitle }}</div>
                    @if (!empty($termMetaParts))
                        <div class="po-tracker-term-meta">{{ implode(' · ', $termMetaParts) }}</div>
                    @endif
                    <div class="po-tracker-term-reason">{{ $termReason !== '' ? $termReason : 'Tidak ada keterangan alasan.' }}</div>
                </div>
            </div>
        @else
            @php
                $isApprovedTracker = $po->isApproved() || in_array($po->status_cd, ['APPROVED', 'OPEN', 'PARTIAL', 'COMPLETED', 'CLOSED'], true);
                $approverNmTracker = $po->approver?->name ?? (!empty($po->approved_by) ? $po->approved_by : null);
                $approvedAtTracker = $po->approved_at ? \Carbon\Carbon::parse($po->approved_at)->locale('id')->translatedFormat('d M Y, H:i') : null;

                $s1State = 'is-pending';
                $s1Status = 'Draft';
                $s1Meta = 'Belum diajukan';
                if ($isApprovedTracker) {
                    $s1State = 'is-done';
                    $s1Status = 'Disetujui';
                    $s1Parts = array_filter([$approverNmTracker, $approvedAtTracker]);
                    $s1Meta = !empty($s1Parts) ? implode(' · ', $s1Parts) : 'Telah disetujui';
                } elseif ($po->status_cd === 'PENDING_APPROVAL') {
                    $s1State = 'is-active';
                    $s1Status = 'Menunggu Approval';
                    $s1Meta = $approverNmTracker ? ('Atasan: ' . $approverNmTracker) : 'Menunggu verifikasi atasan';
                } elseif ($po->status_cd === 'REVISION') {
                    $s1State = 'is-revision';
                    $s1Status = 'Perlu Revisi';
                    $s1Meta = 'Menunggu perbaikan dokumen';
                }

                $isSentTracker = $po->isSentToSupplier();
                $sentAtTracker = $po->sent_to_supplier_at ? \Carbon\Carbon::parse($po->sent_to_supplier_at)->locale('id')->translatedFormat('d M Y, H:i') : null;
                $qcCountTracker = $po->qcInbound->count();

                $s2State = 'is-pending';
                $s2Status = 'Belum Dikirim';
                $s2Meta = 'Menunggu pengiriman';
                if ($isSentTracker) {
                    $s2State = 'is-done';
                    $s2Status = 'Terkirim';
                    $s2Meta = $sentAtTracker ?: 'Sudah dikirim ke supplier';
                } elseif ($totalTerima > 0 || $qcCountTracker > 0) {
                    $s2State = 'is-skipped';
                    $s2Status = 'Belum Dikirim';
                    $s2Meta = 'Penerimaan tanpa kirim email';
                } elseif ($isApprovedTracker) {
                    $s2State = 'is-active';
                    $s2Status = 'Belum Dikirim';
                    $s2Meta = 'Siap dikirim ke supplier';
                }

                $isClosedTracker = !empty($po->closed_at) || $po->status_cd === 'CLOSED';
                $s3State = 'is-pending';
                $s3Status = 'Belum Diterima';
                $s3Meta = '0 / ' . $formatQty($totalPesan) . ' (0%)';
                if ($totalTerima > 0) {
                    $s3State = ($pct >= 100 || $po->status_cd === 'COMPLETED' || $isClosedTracker) ? 'is-done' : 'is-active';
                    $s3Status = $formatQty($totalTerima) . ' / ' . $formatQty($totalPesan) . ' (' . $pct . '%)';
                    $s3Meta = $qcCountTracker > 0 ? ($qcCountTracker . ' tiket QC tercatat') : 'Penerimaan barang tercatat';
                } elseif ($qcCountTracker > 0) {
                    $s3State = 'is-active';
                    $s3Status = '0 / ' . $formatQty($totalPesan) . ' (0%)';
                    $s3Meta = $qcCountTracker . ' tiket QC · Menunggu masuk gudang';
                } elseif ($isSentTracker) {
                    $s3State = 'is-active';
                    $s3Status = 'Belum Diterima';
                    $s3Meta = '0 / ' . $formatQty($totalPesan) . ' (0%)';
                }

                $closedAtTracker = $po->closed_at ? \Carbon\Carbon::parse($po->closed_at)->locale('id')->translatedFormat('d M Y, H:i') : null;
                $s4State = 'is-pending';
                $s4Status = 'Belum Selesai';
                $s4Meta = $totalTerima > 0 ? ('Berjalan (' . $pct . '%)') : 'Menunggu realisasi';
                if ($isClosedTracker) {
                    $s4State = 'is-done';
                    $s4Status = 'Ditutup (Batal Sisa)';
                    $s4Meta = $closedAtTracker ? ($closedAtTracker . ' · ' . $pct . '%') : ('Selesai ' . $pct . '%');
                } elseif ($po->status_cd === 'COMPLETED' || $pct >= 100) {
                    $s4State = 'is-done';
                    $s4Status = 'Selesai (100%)';
                    $s4Meta = $po->isOverPo() ? ('Realisasi ' . $pct . '% (Over PO)') : 'Kuota terpenuhi';
                }

                $trackerSteps = [
                    ['num' => 1, 'title' => 'Persetujuan Atasan', 'state' => $s1State, 'status' => $s1Status, 'meta' => $s1Meta],
                    ['num' => 2, 'title' => 'Kirim ke Supplier', 'state' => $s2State, 'status' => $s2Status, 'meta' => $s2Meta],
                    ['num' => 3, 'title' => 'QC & Penerimaan', 'state' => $s3State, 'status' => $s3Status, 'meta' => $s3Meta],
                    ['num' => 4, 'title' => 'Selesai / Penutupan', 'state' => $s4State, 'status' => $s4Status, 'meta' => $s4Meta],
                ];
            @endphp
            <div class="po-progress-tracker">
                @foreach ($trackerSteps as $idx => $step)
                    @php
                        $nextStep = $trackerSteps[$idx + 1] ?? null;
                        $lineFilled = $nextStep && ($step['state'] === 'is-done' || ($step['state'] === 'is-skipped' && $nextStep['state'] !== 'is-pending'));
                    @endphp
                    <div class="po-step {{ $step['state'] }}">
                        <div class="po-step-head">
                            <span class="po-step-circle">
                                @if ($step['state'] === 'is-done')
                                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                @elseif ($step['state'] === 'is-active')
                                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="4" fill="currentColor" stroke="none"/></svg>
                                @elseif ($step['state'] === 'is-skipped')
                                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12h14"/></svg>
                                @elseif ($step['state'] === 'is-revision')
                                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01"/></svg>
                                @else
                                    <span class="po-step-num">{{ $step['num'] }}</span>
                                @endif
                            </span>
                            @if ($idx < count($trackerSteps) - 1)
                                <span class="po-step-line {{ $lineFilled ? 'is-filled' : '' }}" aria-hidden="true"></span>
                            @endif
                        </div>
                        <div class="po-step-body">
                            <div class="po-step-title">{{ $step['title'] }}</div>
                            <div class="po-step-status tabular-nums">{{ $step['status'] }}</div>
                            <div class="po-step-meta tabular-nums">{{ $step['meta'] }}</div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    {{-- 3. OPERATIONAL STATUS BANNERS --}}
    <div class="no-print">
        @if ($po->status_cd == 'CLOSED' || (!empty($po->closed_at) && $po->status_cd == 'COMPLETED'))
            <div class="po-alert-banner po-alert-success">
                <div class="po-alert-inner">
                    <div class="po-alert-icon">
                        <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </div>
                    <div>
                        <h4 class="po-alert-title">Dokumen PO Telah Selesai (Sisa Kuota Dibatalkan Resmi)</h4>
                        <p class="po-alert-desc">
                            Diselesaikan pada <strong>{{ $po->closed_at ? \Carbon\Carbon::parse($po->closed_at)->format('d/m/Y H:i') : '-' }}</strong> &middot; Oleh <strong>{{ $po->closed_by ?? '-' }}</strong>
                        </p>
                        @if ($po->closed_reason)
                            <div class="po-alert-reason">
                                <strong>Alasan:</strong> {{ $po->closed_reason }}
                            </div>
                        @endif
                    </div>
                </div>
                <div class="po-alert-actions">
                    <a href="{{ route('gudang.po.berita_acara', $po->po_id) }}" target="_blank" class="btn-pill-outline btn-banner-danger-outline">
                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        <span>Cetak Berita Acara</span>
                    </a>
                </div>
            </div>
        @elseif ($po->status_cd == 'PENDING_APPROVAL')
            <div class="po-alert-banner po-alert-warning">
                <div class="po-alert-inner">
                    <div class="po-alert-icon">
                        <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </div>
                    <div>
                        <h4 class="po-alert-title">Menunggu Persetujuan Atasan</h4>
                        <p class="po-alert-desc">
                            Dialamatkan kepada <strong>{{ $po->approver?->name ?? 'Atasan Penyetuju' }}</strong>
                            @if ($po->approver?->email) ({{ $po->approver->email }}) @endif
                            untuk verifikasi sebelum diteruskan ke supplier.
                        </p>
                    </div>
                </div>
                <div class="po-alert-actions">
                    <form action="{{ route('gudang.po.resend_approval', $po->po_id) }}" method="POST" class="action-dropdown-form">
                        @csrf
                        <button type="submit" class="btn-pill-dark">
                            <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                            <span>Kirim Email Approval</span>
                        </button>
                    </form>
                </div>
            </div>
        @elseif ($po->status_cd == 'REVISION')
            <div class="po-alert-banner po-alert-info">
                <div class="po-alert-inner">
                    <div class="po-alert-icon">
                        <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                    </div>
                    <div>
                        <h4 class="po-alert-title">Permintaan Revisi dari Atasan</h4>
                        <p class="po-alert-desc">
                            Atasan meminta penyesuaian dokumen. Periksa catatan revisi dan perbarui data PO.
                        </p>
                    </div>
                </div>
                <div class="po-alert-actions">
                    <a href="{{ route('gudang.po.edit', $po->po_id) }}" class="btn-pill-dark">
                        <span>Edit PO Sekarang</span>
                    </a>
                </div>
            </div>
        @endif

        {{-- 4. KPI METRICS CARDS (4 CLEAN CARDS) --}}
        <div class="po-metrics-grid">
            {{-- KPI 1: Total Nilai Tagihan --}}
            <div class="po-metric-card">
                <div class="po-metric-top">
                    <div class="po-metric-header-left">
                        <span class="po-metric-icon">
                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                        </span>
                        <span class="po-metric-label">Total Nilai Tagihan</span>
                    </div>
                </div>
                <div class="po-metric-value">Rp {{ number_format($displayTotalPO, 0, ',', '.') }}</div>
                <div class="po-metric-footer tabular-nums">{{ $po->details->count() }} item bahan &middot; {{ $formatQty($totalPesan) }} kuantitas</div>
            </div>

            {{-- KPI 2: Realisasi Masuk --}}
            <div class="po-metric-card">
                <div class="po-metric-top">
                    <div class="po-metric-header-left">
                        <span class="po-metric-icon">
                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                        </span>
                        <span class="po-metric-label">Realisasi Masuk</span>
                    </div>
                    <span class="po-badge tabular-nums {{ $pct >= 100 ? 'po-badge-completed' : ($pct > 0 ? 'po-badge-pending' : 'po-badge-draft') }}">{{ $pct }}%</span>
                </div>
                <div class="po-metric-value {{ $pct >= 100 ? 'po-metric-value-emerald' : '' }}">Rp {{ number_format((float) $po->realisasi_nominal, 0, ',', '.') }}</div>
                <div class="po-metric-footer">
                    <div class="po-progress-bar">
                        <div class="po-progress-fill {{ $pct >= 100 ? 'po-progress-fill-emerald' : ($pct > 0 ? 'po-progress-fill-dark' : 'po-progress-fill-muted') }}" style="width: {{ min(100, $pct) }}%;"></div>
                    </div>
                    <span class="tabular-nums">Diterima fisik: {{ $formatQty($totalTerima) }} unit</span>
                </div>
            </div>

            {{-- KPI 3: Sisa Belum Tiba --}}
            <div class="po-metric-card">
                <div class="po-metric-top">
                    <div class="po-metric-header-left">
                        <span class="po-metric-icon">
                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 17a2 2 0 100-4 2 2 0 000 4zm10 0a2 2 0 100-4 2 2 0 000 4zM4 17h1m4 0h6m4 0h1m-1-4V6a1 1 0 00-1-1H4a1 1 0 00-1 1v7m14 0h3l2 3v1a1 1 0 01-1 1h-1m-17 0H3a1 1 0 01-1-1v-1l2-3h12"/>
                            </svg>
                        </span>
                        <span class="po-metric-label">{{ !empty($po->closed_at) ? 'Sisa Batal Resmi' : 'Sisa Belum Tiba' }}</span>
                    </div>
                </div>
                <div class="po-metric-value {{ !empty($po->closed_at) ? 'po-metric-value-rose' : ($totalSisa > 0 ? 'po-metric-value-amber' : 'po-metric-value-emerald') }}">{{ $formatQty($totalSisa) }}</div>
                <div class="po-metric-footer">
                    @if (!empty($po->closed_at))
                        <span class="po-metric-footer-danger">Arsip ditutup</span> &middot; Kuota dibatalkan
                    @elseif ($totalSisa > 0)
                        Menunggu pengiriman supplier
                    @else
                        Lengkap seluruhnya (100%)
                    @endif
                </div>
            </div>

            {{-- KPI 4: Tanggal PO & ETA --}}
            <div class="po-metric-card">
                <div class="po-metric-top">
                    <div class="po-metric-header-left">
                        <span class="po-metric-icon">
                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                            </svg>
                        </span>
                        <span class="po-metric-label">Tanggal PO &amp; ETA</span>
                    </div>
                    @if ($isLateEta)
                        <span class="po-badge po-badge-rejected">Lewat ETA</span>
                    @endif
                </div>
                <div class="po-metric-value po-metric-value-sm">{{ \Carbon\Carbon::parse($po->po_tgl)->format('d/m/Y') }}</div>
                <div class="po-metric-footer tabular-nums">
                    Estimasi tiba:
                    @if ($po->tgl_estimasi_datang)
                        <span class="po-metric-footer-strong">{{ \Carbon\Carbon::parse($po->tgl_estimasi_datang)->format('d/m/Y') }}</span>
                    @else
                        <span>-</span>
                    @endif
                </div>
            </div>
        </div>

        {{-- 5. WORKSPACE GRID --}}
        <div class="po-workspace-grid">

            {{-- LEFT MAIN COLUMN --}}
            <div class="po-main-column">

                {{-- CARD 1: RINCIAN BARANG YANG DIPESAN (8 KOLOM BERSIH) + RINGKASAN FINANSIAL --}}
                <div class="po-card">
                    <div class="po-card-header">
                        <h3 class="po-card-title">
                            <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                            <span>Rincian Barang yang Dipesan</span>
                            <span class="po-card-subtitle">({{ $po->details->count() }} item)</span>
                        </h3>
                    </div>

                    <div class="po-table-responsive">
                        <table class="po-table">
                            <thead>
                                <tr>
                                    <th class="col-no">#</th>
                                    <th>Komoditas / Bahan Baku</th>
                                    <th class="col-right">Pesan</th>
                                    <th class="col-right">Diterima</th>
                                    <th class="col-right">{{ !empty($po->closed_at) ? 'Sisa Batal' : 'Sisa' }}</th>
                                    <th class="col-right">Harga Satuan</th>
                                    <th class="col-center">Pajak</th>
                                    <th class="col-right">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($po->details as $index => $item)
                                    @php
                                        $satuanCode = $item->barang?->satuanDasar?->satuan_cd ?? ($item->barang?->satuanDasar?->satuan_nm ?? '-');
                                        $diskonPct = (float) ($item->diskon_persen ?? 0);
                                        $diskonUnit = (float) ($item->diskon_nominal ?? 0);
                                        if ($diskonUnit <= 0 && $diskonPct > 0) {
                                            $diskonUnit = (float) $item->harga_nominal * ($diskonPct / 100);
                                        }
                                        $diskonRowNominal = (float) $item->pesan_qty * $diskonUnit;
                                        $potNom = (float) ($item->potongan_nominal ?? 0);
                                        $isPpn = ($item->ppn_tipe ?? '') === 'PPN_11';

                                        $subTagihan = (float) ($item->subtotal_tagihan ?? 0);
                                        $subNominal = (float) ($item->subtotal_nominal ?? 0);
                                        $subNetto = (float) ($item->subtotal_netto ?? 0);
                                        $calcManual = (float) $item->pesan_qty * (float) $item->harga_nominal;

                                        $subtotalRow = $subTagihan > 0 ? $subTagihan : ($subNominal > 0 ? $subNominal : ($subNetto > 0 ? $subNetto : $calcManual));

                                        $taxCode = $item->pajak?->pajak_cd ?? ($item->ppn_tipe ?? ($isPpn ? 'PPN 11%' : ''));
                                        if ($item->pajak?->sifat_pajak === 'POTONG' || str_contains(strtoupper($taxCode), 'PPH')) {
                                            $taxCode = \App\Models\Gudang\DatPoHdr::formatShortPphName($taxCode);
                                        } elseif (strlen($taxCode) > 12) {
                                            $taxCode = substr($taxCode, 0, 12);
                                        }
                                        $taxTarif = $item->pajak ? (float) $item->pajak->tarif_persen : ($isPpn ? 11 : 0);
                                        $taxInc = (bool) ($item->is_harga_termasuk_pajak ?? $po->is_harga_termasuk_pajak);
                                        $isPotongRow = ($item->pajak?->sifat_pajak === 'POTONG');

                                        $itemReturQty = $returQtyByPodtl[(int) $item->podtl_id] ?? 0.0;
                                        if (!empty($returQtyByBarangFallback[(int) $item->barang_id])) {
                                            $itemReturQty += $returQtyByBarangFallback[(int) $item->barang_id];
                                            unset($returQtyByBarangFallback[(int) $item->barang_id]);
                                        }
                                    @endphp
                                    <tr>
                                        <td class="col-no">{{ $index + 1 }}</td>
                                        <td>
                                            <span class="po-item-name">{{ $item->barang?->barang_nm ?? '-' }}</span>
                                            <span class="po-item-code">{{ $item->barang?->barang_cd ?? '-' }}</span>
                                        </td>
                                        <td class="col-right">
                                            <span class="po-qty-val">{{ $formatQty($item->pesan_qty) }}</span>
                                            <span class="po-qty-unit">{{ $satuanCode }}</span>
                                        </td>
                                        <td class="col-right">
                                            <span class="po-qty-val po-qty-received">{{ $formatQty($item->terima_qty) }}</span>
                                            <span class="po-qty-unit">{{ $satuanCode }}</span>
                                            @if ($item->isOverPo())
                                                <div>
                                                    <span class="po-badge po-badge-over po-badge-sm">
                                                        Over +{{ $formatQty($item->over_qty) }}
                                                    </span>
                                                </div>
                                            @endif
                                            @if ($itemReturQty > 0)
                                                <div class="po-qty-retur-sub">
                                                    Diretur: -{{ $formatQty($itemReturQty) }} {{ $satuanCode }}
                                                </div>
                                            @endif
                                        </td>
                                        <td class="col-right">
                                            @if (!empty($po->closed_at) && (float) $item->sisa_qty > 0)
                                                <span class="po-qty-val po-qty-sisa-rose">{{ $formatQty($item->sisa_qty) }}</span>
                                                <span class="po-qty-unit">{{ $satuanCode }}</span>
                                                <div>
                                                    <span class="po-badge po-badge-rejected po-badge-sm">Batal</span>
                                                </div>
                                            @else
                                                <span class="po-qty-val {{ (float) $item->sisa_qty > 0 ? 'po-qty-sisa-amber' : 'po-qty-sisa-muted' }}">
                                                    {{ $formatQty($item->sisa_qty) }}
                                                </span>
                                                <span class="po-qty-unit">{{ $satuanCode }}</span>
                                            @endif
                                        </td>
                                        <td class="col-right text-mono">
                                            <div>Rp {{ number_format((float) $item->harga_nominal, 0, ',', '.') }}</div>
                                            @if ($diskonPct > 0 || $diskonRowNominal > 0 || $potNom > 0)
                                                <div class="po-price-sub">
                                                    @if ($diskonPct > 0 || $diskonRowNominal > 0)
                                                        Disk. {{ $diskonPct > 0 ? rtrim(rtrim(number_format($diskonPct, 2, ',', '.'), '0'), ',') . '%' : '' }}{{ $diskonRowNominal > 0 ? ($diskonPct > 0 ? ' (-Rp ' . number_format($diskonRowNominal, 0, ',', '.') . ')' : '-Rp ' . number_format($diskonRowNominal, 0, ',', '.')) : '' }}
                                                    @endif
                                                    @if (($diskonPct > 0 || $diskonRowNominal > 0) && $potNom > 0)
                                                        &middot;
                                                    @endif
                                                    @if ($potNom > 0)
                                                        Pot. -Rp {{ number_format($potNom, 0, ',', '.') }}
                                                    @endif
                                                </div>
                                            @endif
                                        </td>
                                        <td class="col-center">
                                            @if ($taxTarif > 0)
                                                <span class="po-tax-pill {{ $isPotongRow ? 'po-tax-pill-potong' : ($taxInc ? 'po-tax-pill-inc' : '') }}" title="{{ $item->pajak?->pajak_nm ?? $taxCode }}">
                                                    {{ $taxCode }} &middot; {{ $isPotongRow ? 'Potong' : ($taxInc ? 'Inc' : 'Exc') }}
                                                </span>
                                            @else
                                                <span class="po-qty-sisa-muted">-</span>
                                            @endif
                                        </td>
                                        <td class="col-right po-subtotal-val">
                                            Rp {{ number_format($subtotalRow, 0, ',', '.') }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    {{-- RINGKASAN FINANSIAL --}}
                    @php
                        $fmtPct = fn($val) => rtrim(rtrim(number_format((float) $val, 2, ',', '.'), '0'), ',');

                        $calcSubtotalBruto = (float) ($po->subtotal_bruto ?? 0) > 0
                            ? (float) $po->subtotal_bruto
                            : (float) $po->details->sum(fn($d) => (float) $d->pesan_qty * (float) $d->harga_nominal);

                        if ($calcSubtotalBruto <= 0 && $displayTotalPO > 0) {
                            $calcSubtotalBruto = $displayTotalPO;
                        }

                        $calcDiskonItem = (float) ($po->diskon_total ?? 0) > 0
                            ? (float) $po->diskon_total
                            : (float) $po->details->sum(function ($d) {
                                $u = (float) ($d->diskon_nominal ?? 0);
                                if ($u <= 0 && (float) ($d->diskon_persen ?? 0) > 0) {
                                    $u = (float) $d->harga_nominal * ((float) $d->diskon_persen / 100);
                                }
                                return (float) $d->pesan_qty * $u;
                            });

                        $calcPotongan = (float) ($po->potongan_nominal ?? 0) > 0
                            ? (float) $po->potongan_nominal
                            : (float) $po->details->sum(fn($d) => (float) ($d->potongan_nominal ?? 0));

                        $totalDiskonPo = $calcDiskonItem + $calcPotongan;
                        $uniqueDiscPcts = $po->details->pluck('diskon_persen')->map(fn($v) => round((float) $v, 2))->unique()->values();
                        $uniformDiscPct = ($uniqueDiscPcts->count() === 1 && $uniqueDiscPcts->first() > 0) ? $uniqueDiscPcts->first() : null;

                        $calcDpp = (float) ($po->dpp_nominal ?? 0) > 0
                            ? (float) $po->dpp_nominal
                            : max(0, $calcSubtotalBruto - $calcDiskonItem - $calcPotongan);

                        $calcPpn = (float) ($po->ppn_nominal ?? 0) > 0
                            ? (float) $po->ppn_nominal
                            : (float) $po->details->sum(fn($d) => ($d->pajak && $d->pajak->sifat_pajak === 'POTONG') ? 0 : (float) ($d->ppn_nominal ?? 0));
                        $ppnPersen = (float) ($po->ppn_persen ?? 0);

                        $calcPph = (float) ($po->pph_nominal ?? 0);
                        $pphPersen = (float) ($po->pph_persen ?? 0);
                        $pphLabel = $po->pph
                            ? \App\Models\Gudang\DatPoHdr::formatShortPphName((string) ($po->pph->pajak_cd ?: $po->pph->pajak_nm))
                            : 'PPh';

                        // Backward-compatibility PO lama: PPh tersimpan di ppn_nominal & detail.pajak.sifat_pajak = POTONG
                        $legacyPotongItem = $po->details->first(fn($d) => $d->pajak && $d->pajak->sifat_pajak === 'POTONG');
                        $hasTambahItem = $po->details->contains(fn($d) => $d->pajak && $d->pajak->sifat_pajak !== 'POTONG');

                        if ($calcPph <= 0 && $pphPersen <= 0 && $legacyPotongItem && !$hasTambahItem) {
                            $calcPph = (float) ($po->ppn_nominal ?? 0) > 0
                                ? (float) $po->ppn_nominal
                                : (float) $po->details->sum(fn($d) => (float) ($d->ppn_nominal ?? 0));
                            $pphPersen = (float) ($legacyPotongItem->pajak->tarif_persen ?? $legacyPotongItem->ppn_persen ?? 0);
                            $pphLabel = \App\Models\Gudang\DatPoHdr::formatShortPphName((string) ($legacyPotongItem->pajak->pajak_cd ?: $legacyPotongItem->pajak->pajak_nm));
                            $calcPpn = 0;
                            $ppnPersen = 0;
                        } else {
                            if ($ppnPersen <= 0 && $calcPpn > 0) {
                                $ppnItem = $po->details->first(fn($d) => ($d->pajak && $d->pajak->sifat_pajak !== 'POTONG') || ($d->ppn_tipe ?? '') === 'PPN_11');
                                $ppnPersen = (float) ($ppnItem?->pajak?->tarif_persen ?? $ppnItem?->ppn_persen ?? 0);
                                if ($ppnPersen <= 0 && $calcDpp > 0) {
                                    $ppnPersen = round(($calcPpn / $calcDpp) * 100, 2);
                                }
                            }
                            if ($pphPersen <= 0 && ($calcPph > 0 || $po->pph)) {
                                $pphPersen = (float) ($po->pph?->tarif_persen ?? 0);
                                if ($pphPersen <= 0 && $calcPph > 0 && $calcDpp > 0) {
                                    $pphPersen = round(($calcPph / $calcDpp) * 100, 2);
                                }
                            }
                        }

                        $hasPpn = ($calcPpn > 0 || $ppnPersen > 0);
                        $hasPph = ($calcPph > 0 || $pphPersen > 0);

                        $grandTotalTagihan = $totalTagihanHdr > 0
                            ? $totalTagihanHdr
                            : ($totalNominalHdr > 0 ? $totalNominalHdr : max(0, $calcDpp + ($po->is_harga_termasuk_pajak ? 0 : $calcPpn) - $calcPph));

                        if ($grandTotalTagihan <= 0 && $displayTotalPO > 0) {
                            $grandTotalTagihan = $displayTotalPO;
                        }

                        $taxMetaParts = [];
                        if ($hasPpn) {
                            $ppnTag = 'PPN (' . ($ppnPersen > 0 ? $fmtPct($ppnPersen) . '%' : '0%') . ')';
                            $taxMetaParts[] = $po->is_harga_termasuk_pajak ? $ppnTag . ' Termasuk' : $ppnTag . ' Eksklusif';
                        }
                        if ($hasPph) {
                            $taxMetaParts[] = $pphLabel . ($pphPersen > 0 ? ' (' . $fmtPct($pphPersen) . '%)' : '') . ' Potong';
                        }
                        $taxMetaLabel = !empty($taxMetaParts) ? 'Pajak: ' . implode(' + ', $taxMetaParts) : 'Pajak: Tanpa Pajak';
                    @endphp

                    <div class="po-items-footer-bar">
                        <div class="po-items-footer-meta">
                            <div class="po-footer-meta-title">Ringkasan Dokumen</div>
                            <div class="po-footer-meta-list">
                                <span>{{ $po->details->count() }} baris item &middot; Total pesan {{ $formatQty($totalPesan) }} unit</span>
                                <span>{{ $taxMetaLabel }}</span>
                                <span>Seluruh nominal dalam Rupiah (IDR)</span>
                            </div>
                        </div>

                        <div class="po-financial-breakdown">
                            @if ($totalDiskonPo > 0)
                                <div class="po-breakdown-row">
                                    <span>Subtotal (Bruto)</span>
                                    <strong>Rp {{ number_format($calcSubtotalBruto, 0, ',', '.') }}</strong>
                                </div>

                                @if ($calcDiskonItem > 0)
                                    <div class="po-breakdown-row po-breakdown-row-deduct">
                                        <span>Diskon{{ $uniformDiscPct ? ' (' . $fmtPct($uniformDiscPct) . '%)' : '' }}</span>
                                        <strong>- Rp {{ number_format($calcDiskonItem, 0, ',', '.') }}</strong>
                                    </div>
                                @endif

                                @if ($calcPotongan > 0)
                                    <div class="po-breakdown-row po-breakdown-row-deduct">
                                        <span>Potongan Harga</span>
                                        <strong>- Rp {{ number_format($calcPotongan, 0, ',', '.') }}</strong>
                                    </div>
                                @endif

                                <div class="po-breakdown-divider"></div>
                            @endif

                            <div class="po-breakdown-row">
                                <span>Total (DPP)</span>
                                <strong>Rp {{ number_format($calcDpp, 0, ',', '.') }}</strong>
                            </div>

                            @if ($hasPpn)
                                <div class="po-breakdown-row">
                                    <span>PPN ({{ $fmtPct($ppnPersen) }}%){{ $po->is_harga_termasuk_pajak ? ' (Termasuk)' : '' }}</span>
                                    <strong>{{ $po->is_harga_termasuk_pajak ? '' : '+ ' }}Rp {{ number_format($calcPpn, 0, ',', '.') }}</strong>
                                </div>
                            @endif

                            @if ($hasPph)
                                <div class="po-breakdown-row po-breakdown-row-deduct">
                                    <span>{{ $pphLabel }} ({{ $fmtPct($pphPersen) }}%)</span>
                                    <strong>- Rp {{ number_format($calcPph, 0, ',', '.') }}</strong>
                                </div>
                            @endif

                            <div class="po-breakdown-grand-total">
                                <span>Total Tagihan PO</span>
                                <strong>Rp {{ number_format($grandTotalTagihan, 0, ',', '.') }}</strong>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- CARD 2: TAB TERPADU (GRN / QC INBOUND / RIWAYAT REVISI) --}}
                <div class="po-card">
                    <div class="po-tabs-header">
                        <div class="po-segmented-tabs" role="tablist" aria-label="Riwayat Dokumen PO">
                            <button type="button"
                                    class="po-tab-btn active"
                                    role="tab"
                                    aria-selected="true"
                                    data-tab-target="grn">
                                <span>Kedatangan GRN</span>
                                <span class="po-tab-count">{{ $po->penerimaan->count() }}</span>
                            </button>
                            <button type="button"
                                    class="po-tab-btn"
                                    role="tab"
                                    aria-selected="false"
                                    data-tab-target="qc">
                                <span>Uji Mutu QC</span>
                                <span class="po-tab-count">{{ $po->qcInbound->count() }}</span>
                            </button>
                            <button type="button"
                                    class="po-tab-btn"
                                    role="tab"
                                    aria-selected="false"
                                    data-tab-target="revisi">
                                <span>Riwayat Revisi</span>
                                <span class="po-tab-count">{{ $po->revisiLog->count() }}</span>
                            </button>
                            <button type="button"
                                    class="po-tab-btn"
                                    role="tab"
                                    aria-selected="false"
                                    data-tab-target="retur">
                                <span>Retur Pembelian</span>
                                <span class="po-tab-count">{{ $po->returs->count() }}</span>
                            </button>
                        </div>

                        <a href="{{ route('qc.inbound.index') }}" class="btn-table-sm">
                            <span>Antrean QC</span>
                            <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                        </a>
                    </div>

                    {{-- TAB PANEL 1: GRN --}}
                    <div class="po-tab-panel active" data-tab-panel="grn" role="tabpanel">
                        @if ($po->penerimaan->isNotEmpty())
                            <div class="po-table-responsive">
                                <table class="po-table">
                                    <thead>
                                        <tr>
                                            <th>No. Penerimaan</th>
                                            <th>Tanggal Tiba</th>
                                            <th>Ketepatan Jadwal</th>
                                            <th>Gudang Masuk</th>
                                            <th>Status</th>
                                            <th class="col-right">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($po->penerimaan as $terima)
                                            @php
                                                $tglTerima = \Carbon\Carbon::parse($terima->terima_tgl);
                                                $eta = $po->tgl_estimasi_datang ? \Carbon\Carbon::parse($po->tgl_estimasi_datang) : null;
                                            @endphp
                                            <tr>
                                                <td>
                                                    <a href="{{ route('gudang.terima.show', $terima->terima_id) }}" class="po-link-code">
                                                        {{ $terima->terima_no }}
                                                    </a>
                                                </td>
                                                <td>{{ $tglTerima->format('d/m/Y') }}</td>
                                                <td>
                                                    @if ($eta)
                                                        @if ($tglTerima->lt($eta))
                                                            <span class="po-badge po-badge-completed">Lebih Cepat</span>
                                                        @elseif ($tglTerima->equalTo($eta))
                                                            <span class="po-badge po-badge-approved">Tepat Waktu</span>
                                                        @else
                                                            <span class="po-badge po-badge-rejected">Terlambat</span>
                                                        @endif
                                                    @else
                                                        <span class="po-qty-sisa-muted">-</span>
                                                    @endif
                                                </td>
                                                <td>{{ $terima->gudang?->gudang_nm ?? '-' }}</td>
                                                <td><span class="po-badge po-badge-completed">Diterima Fisik</span></td>
                                                <td class="col-right">
                                                    <a href="{{ route('gudang.terima.show', $terima->terima_id) }}" class="btn-table-sm">
                                                        Lihat SJ
                                                    </a>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <div class="po-empty-compact">
                                <div class="po-empty-icon">
                                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"/></svg>
                                </div>
                                <div>
                                    <span class="po-empty-title">Belum ada riwayat kedatangan barang</span>
                                    <p class="po-empty-desc">Penerimaan barang fisik akan tercatat di sini saat armada tiba dan diproses melalui Menu Aksi.</p>
                                </div>
                            </div>
                        @endif
                    </div>

                    {{-- TAB PANEL 2: QC INBOUND --}}
                    <div class="po-tab-panel" data-tab-panel="qc" role="tabpanel">
                        @if ($po->qcInbound->isNotEmpty())
                            <div class="po-table-responsive">
                                <table class="po-table">
                                    <thead>
                                        <tr>
                                            <th>No. Tiket QC</th>
                                            <th>Armada &amp; Supir</th>
                                            <th>Komoditas</th>
                                            <th class="col-right">Bruto / Datang</th>
                                            <th class="col-right">Reject / Ditolak</th>
                                            <th class="col-right">Netto Lolos</th>
                                            <th class="col-center">Keputusan Mutu</th>
                                            <th class="col-center">Status GRN</th>
                                            <th class="col-right">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($po->qcInbound as $qc)
                                            @php
                                                $firstDtl = $qc->details->first();
                                                $tglPeriksa = $qc->tgl_periksa ? \Carbon\Carbon::parse($qc->tgl_periksa) : null;
                                                $brutoTotal = (float) $qc->details->sum('qty_timbang_gross');
                                                if ($brutoTotal <= 0) {
                                                    $brutoTotal = (float) ($qc->jumlah_di_pabrik ?? $qc->jumlah_surat_jalan ?? 0);
                                                }
                                                $rejectTotal = (float) $qc->details->sum('qty_reject');
                                                $nettoTotal = (float) $qc->details->sum('qty_netto_lolos');
                                                $satuanNm = $firstDtl?->barang?->satuanDasar?->satuan_cd ?? ($firstDtl?->barang?->satuanDasar?->satuan_nm ?? 'KG');
                                                $terimaLinked = $qc->terima;
                                                $statusQc = strtoupper((string) $qc->status_qc);
                                                $isRejectedTotal = in_array($statusQc, ['DITOLAK_TOTAL', 'DITOLAK', 'REJECT', 'REJECTED'], true);
                                                $isPartial = in_array($statusQc, ['DITERIMA_PARSIAL', 'DITOLAK_PARSIAL', 'PARTIAL', 'SEBAGIAN', 'REJECT_PARTIAL'], true);

                                                $dtlNotes = $qc->details
                                                    ->pluck('catatan_dtl')
                                                    ->filter(fn($n) => is_string($n) && trim($n) !== '')
                                                    ->map(fn($n) => trim((string) $n))
                                                    ->unique()
                                                    ->values()
                                                    ->all();
                                                $headerNote = trim((string) ($qc->catatan_umum ?? ''));
                                                if ($headerNote !== '' && !in_array($headerNote, $dtlNotes, true)) {
                                                    $dtlNotes[] = $headerNote;
                                                }
                                                $alasanReject = implode(' · ', $dtlNotes);
                                            @endphp
                                            <tr>
                                                <td>
                                                    <a href="{{ route('qc.inbound.show', $qc->qc_id) }}" class="po-link-code">
                                                        {{ $qc->qc_no }}
                                                    </a>
                                                    <div class="po-cell-sub">
                                                        {{ $tglPeriksa ? $tglPeriksa->format('d/m/Y H:i') : '-' }}
                                                    </div>
                                                </td>
                                                <td>
                                                    <span class="po-item-name">{{ $qc->plat_nomor_truk ?: '-' }}</span>
                                                    <span class="po-cell-sub">{{ $qc->sopir_nama ?: 'Sopir -' }}</span>
                                                </td>
                                                <td>
                                                    <span class="po-item-name">{{ $firstDtl?->barang?->barang_nm ?: ($qc->nama_jenis ?: '-') }}</span>
                                                </td>
                                                <td class="col-right text-mono">
                                                    @if ($brutoTotal > 0)
                                                        <span class="po-qty-val">{{ $formatQty($brutoTotal) }}</span>
                                                        <span class="po-qty-unit">{{ $satuanNm }}</span>
                                                    @else
                                                        <span class="po-muted">-</span>
                                                    @endif
                                                </td>
                                                <td class="col-right">
                                                    @if ($rejectTotal > 0)
                                                        <span class="po-badge po-badge-rejected text-mono">
                                                            Reject: {{ $formatQty($rejectTotal) }} {{ $satuanNm }}
                                                        </span>
                                                        @if ($alasanReject !== '')
                                                            <div class="po-cell-sub po-reject-note" title="{{ $alasanReject }}">
                                                                {{ \Illuminate\Support\Str::limit($alasanReject, 65) }}
                                                            </div>
                                                        @endif
                                                    @elseif ($isRejectedTotal && $alasanReject !== '')
                                                        <span class="po-badge po-badge-rejected">Ditolak</span>
                                                        <div class="po-cell-sub po-reject-note" title="{{ $alasanReject }}">
                                                            {{ \Illuminate\Support\Str::limit($alasanReject, 65) }}
                                                        </div>
                                                    @else
                                                        <span class="po-muted">-</span>
                                                    @endif
                                                </td>
                                                <td class="col-right text-mono">
                                                    <span class="po-qty-val {{ $nettoTotal > 0 ? 'po-qty-received' : 'po-qty-sisa-muted' }}">{{ $formatQty($nettoTotal) }}</span>
                                                    <span class="po-qty-unit">{{ $satuanNm }}</span>
                                                </td>
                                                <td class="col-center">
                                                    @if ($isRejectedTotal)
                                                        <span class="po-badge po-badge-rejected">Ditolak QC</span>
                                                    @elseif ($isPartial)
                                                        <span class="po-badge po-badge-pending">Lolos Bersyarat</span>
                                                    @elseif ($statusQc === 'HOLD')
                                                        <span class="po-badge po-badge-pending">Hold QC</span>
                                                    @elseif ($statusQc === 'DRAFT')
                                                        <span class="po-badge po-badge-draft">Sedang Diuji</span>
                                                    @else
                                                        <span class="po-badge po-badge-completed">Lulus Uji Mutu</span>
                                                    @endif
                                                </td>
                                                <td class="col-center">
                                                    @if ($terimaLinked)
                                                        <span class="po-badge po-badge-approved">Sudah GRN</span>
                                                    @elseif ($isRejectedTotal)
                                                        <span class="po-badge po-badge-draft">Tidak Ada GRN</span>
                                                    @else
                                                        <span class="po-badge po-badge-draft">Menunggu GRN</span>
                                                    @endif
                                                </td>
                                                <td class="col-right">
                                                    <div class="po-qc-actions">
                                                        <a href="{{ route('qc.inbound.show', $qc->qc_id) }}" class="btn-table-sm">
                                                            Detail
                                                        </a>
                                                        <a href="{{ route('gudang.qc.haccp_cetak', $qc->qc_id) }}" target="_blank" class="btn-table-sm btn-table-sm-sky">
                                                            HACCP
                                                        </a>
                                                    </div>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <div class="po-empty-compact">
                                <div class="po-empty-icon">
                                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                                </div>
                                <div>
                                    <span class="po-empty-title">Belum ada inspeksi mutu QC</span>
                                    <p class="po-empty-desc">Rekaman uji mutu dan refraksi kadar air otomatis muncul saat truk tiba dan diuji di lapangan.</p>
                                </div>
                            </div>
                        @endif
                    </div>

                    {{-- TAB PANEL 3: RIWAYAT REVISI --}}
                    <div class="po-tab-panel" data-tab-panel="revisi" role="tabpanel">
                        @if ($po->revisiLog->isNotEmpty())
                            <div class="po-table-responsive">
                                <table class="po-table">
                                    <thead>
                                        <tr>
                                            <th>Versi &amp; Waktu</th>
                                            <th>Diedit Oleh</th>
                                            <th>Kategori</th>
                                            <th>Rincian Perubahan</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($po->revisiLog as $log)
                                            @php
                                                $tglRev = $log->revisi_tgl ? \Carbon\Carbon::parse($log->revisi_tgl) : null;
                                                $diffs = $log->perubahan_json ?? [];
                                            @endphp
                                            <tr>
                                                <td class="col-top">
                                                    <span class="po-badge po-badge-approved text-mono">{{ $log->revisi_no ?: 'REV' }}</span>
                                                    <div class="po-cell-sub">
                                                        {{ $tglRev ? $tglRev->format('d/m/Y H:i') : '-' }} WIB
                                                    </div>
                                                </td>
                                                <td class="col-top">
                                                    <span class="po-item-name">{{ $log->user_nama ?: 'SYSTEM' }}</span>
                                                    <span class="po-cell-sub">{{ $log->user_role ?: 'Operator' }}</span>
                                                </td>
                                                <td class="col-top">
                                                    <span class="po-badge po-badge-draft">
                                                        {{ str_replace('_', ' ', $log->kategori_perubahan ?: 'KOMPREHENSIF') }}
                                                    </span>
                                                </td>
                                                <td class="col-top">
                                                    @if (!empty($log->alasan_edit))
                                                        <div class="po-rev-reason">
                                                            Alasan: {{ $log->alasan_edit }}
                                                        </div>
                                                    @endif

                                                    @if (!empty($diffs) && is_array($diffs))
                                                        <div class="po-rev-list">
                                                            @foreach ($diffs as $df)
                                                                <div class="po-rev-item">
                                                                    <span class="po-rev-label">{{ $df['label'] ?? ($df['field'] ?? 'Field') }}</span>
                                                                    <div class="po-rev-diff">
                                                                        <span class="po-rev-old">{{ $df['sebelum'] ?? '-' }}</span>
                                                                        <span class="po-rev-arrow">&rarr;</span>
                                                                        <span class="po-rev-new">{{ $df['sesudah'] ?? '-' }}</span>
                                                                    </div>
                                                                </div>
                                                            @endforeach
                                                        </div>
                                                    @else
                                                        <span class="po-cell-sub">{{ $log->ringkasan_perubahan ?: '-' }}</span>
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <div class="po-empty-compact">
                                <div class="po-empty-icon">
                                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                </div>
                                <div>
                                    <span class="po-empty-title">Dokumen masih versi orisinal</span>
                                    <p class="po-empty-desc">PO ini belum pernah mengalami perubahan data sejak pertama kali diterbitkan.</p>
                                </div>
                            </div>
                        @endif
                    </div>

                    {{-- TAB PANEL 4: RETUR PEMBELIAN --}}
                    <div class="po-tab-panel" data-tab-panel="retur" role="tabpanel">
                        @if ($po->returs->isNotEmpty())
                            <div class="po-table-responsive">
                                <table class="po-table">
                                    <thead>
                                        <tr>
                                            <th>No. Retur</th>
                                            <th>Tanggal</th>
                                            <th>Tindakan &amp; Status Penggantian</th>
                                            <th>Rincian Item &amp; Qty</th>
                                            <th>Gudang</th>
                                            <th class="col-right">Nominal Retur</th>
                                            @if ($canViewRetur || Auth::user()?->canAccessRetur())
                                                <th class="col-right">Aksi</th>
                                            @endif
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($po->returs as $r)
                                            @php
                                                $tglRetur = $r->retur_tgl ? \Carbon\Carbon::parse($r->retur_tgl) : null;
                                                $replaceStatusCode = strtoupper((string) ($r->replace_status ?: 'PENDING'));
                                                $replaceStatusText = match ($replaceStatusCode) {
                                                    'COMPLETED' => 'Pengganti Lengkap',
                                                    'PARTIAL'   => 'Pengganti Sebagian',
                                                    default     => 'Menunggu Pengganti',
                                                };
                                                $grnPenggantiList = $r->terimaPengganti ?? collect();
                                            @endphp
                                            <tr>
                                                <td class="col-top">
                                                    @if ($canViewRetur)
                                                        <a href="{{ route('gudang.retur.show', $r->retur_id) }}" class="po-link-code">
                                                            {{ $r->retur_no }}
                                                        </a>
                                                    @else
                                                        <span class="po-item-name text-mono">{{ $r->retur_no }}</span>
                                                    @endif
                                                </td>
                                                <td class="col-top tabular-nums">
                                                    {{ $tglRetur ? $tglRetur->format('d/m/Y') : '-' }}
                                                </td>
                                                <td class="col-top">
                                                    <div class="po-retur-tindakan-col">
                                                        <span class="po-badge po-badge-neutral">{{ $r->tindakan_label }}</span>
                                                        @if ($r->tindakan_cd === 'REPLACE')
                                                            <span class="po-retur-replace-status">{{ $replaceStatusText }}</span>
                                                            @if ($grnPenggantiList->isNotEmpty())
                                                                <div class="po-retur-grn-links">
                                                                    @foreach ($grnPenggantiList as $grnPengganti)
                                                                        <a href="{{ route('gudang.terima.show', $grnPengganti->terima_id) }}" class="po-retur-grn-link" title="Lihat GRN Pengganti">
                                                                            GRN: {{ $grnPengganti->terima_no }}
                                                                        </a>
                                                                    @endforeach
                                                                </div>
                                                            @endif
                                                        @endif
                                                    </div>
                                                </td>
                                                <td class="col-top">
                                                    <div class="po-retur-item-list">
                                                        @foreach ($r->details as $rd)
                                                            @php
                                                                $rdSatuan = $rd->barang?->satuanDasar?->satuan_cd ?? ($rd->barang?->satuanDasar?->satuan_nm ?? '');
                                                            @endphp
                                                            <div class="po-retur-item-row">
                                                                <span class="po-item-name">{{ $rd->barang?->barang_nm ?? '-' }}</span>
                                                                <span class="po-retur-item-qty tabular-nums">
                                                                    {{ $formatQty($rd->retur_qty) }} {{ $rdSatuan }}
                                                                </span>
                                                            </div>
                                                        @endforeach
                                                    </div>
                                                </td>
                                                <td class="col-top">
                                                    {{ $r->gudang?->gudang_nm ?? '-' }}
                                                </td>
                                                <td class="col-right col-top po-subtotal-val">
                                                    Rp {{ number_format((float) $r->total_nominal, 0, ',', '.') }}
                                                </td>
                                                @if ($canViewRetur || Auth::user()?->canAccessRetur())
                                                    <td class="col-right col-top">
                                                        <div class="po-qc-actions">
                                                            @if ($canViewRetur)
                                                                <a href="{{ route('gudang.retur.show', $r->retur_id) }}" class="btn-table-sm">
                                                                    Lihat Detail
                                                                </a>
                                                            @endif
                                                            @if (Auth::user()?->canAccessRetur())
                                                                <a href="{{ route('gudang.retur.berita_acara', $r->retur_id) }}" target="_blank" class="btn-table-sm">
                                                                    Berita Acara
                                                                </a>
                                                            @endif
                                                        </div>
                                                    </td>
                                                @endif
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <div class="po-empty-compact">
                                <div class="po-empty-icon">
                                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6"/></svg>
                                </div>
                                <div>
                                    <span class="po-empty-title">Belum ada retur pembelian</span>
                                    <p class="po-empty-desc">Riwayat pengembalian barang ke supplier untuk PO ini akan tercatat di sini.</p>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>

            </div>

            {{-- RIGHT STICKY SIDEBAR (1 PANEL TERPADU BER-DIVIDER RAPI) --}}
            <aside class="po-side-column">
                <div class="po-side-card">

                    {{-- SEKSI 1: MITRA SUPPLIER & TOP --}}
                    <div class="po-side-section">
                        <div class="po-side-section-header">
                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                            <h4 class="po-side-section-title">Mitra Supplier &amp; TOP</h4>
                        </div>
                        <span class="po-side-primary-name">{{ $po->supplier?->supplier_nm ?? '-' }}</span>
                        <span class="po-side-code">{{ $po->supplier?->supplier_cd ?? '-' }}</span>

                        <div class="po-side-dl">
                            <div>
                                <span class="po-side-label">Alamat</span>
                                <span class="po-side-value-left">{{ $po->supplier?->alamat_txt ?? '-' }}</span>
                            </div>
                            <div class="po-side-dl-row">
                                <span class="po-side-label">Kontak</span>
                                <span class="po-side-value po-side-value-strong">{{ $po->supplier?->kontak_no ?? '-' }}</span>
                            </div>
                            <div class="po-side-dl-row">
                                <span class="po-side-label">Term of Payment</span>
                                <span class="po-side-value po-side-value-strong">
                                    {{ $po->term_of_payment ?: ($po->supplier?->top_hari ? 'Tempo ' . $po->supplier->top_hari . ' Hari (Transfer)' : 'Transfer') }}
                                </span>
                            </div>
                        </div>
                    </div>

                    {{-- SEKSI 2: GUDANG TUJUAN --}}
                    <div class="po-side-section">
                        <div class="po-side-section-header">
                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 14v3m4-3v3m4-3v3M3 21h18M3 10h18M3 7l9-4 9 4M4 10h16v11H4V10z"/></svg>
                            <h4 class="po-side-section-title">Gudang Tujuan</h4>
                        </div>
                        <span class="po-side-primary-name">{{ $po->gudang?->gudang_nm ?? '-' }}</span>
                        <span class="po-side-code">{{ $po->gudang?->gudang_cd ?? '-' }}</span>
                        <div class="po-side-dl">
                            <div>
                                <span class="po-side-label">Lokasi Pabrik</span>
                                <span class="po-side-value-left">{{ $po->gudang?->alamat_txt ?? '-' }}</span>
                            </div>
                        </div>
                    </div>

                    {{-- SEKSI 3: METADATA DOKUMEN --}}
                    <div class="po-side-section">
                        <div class="po-side-section-header">
                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            <h4 class="po-side-section-title">Metadata Dokumen</h4>
                        </div>
                        <div class="po-side-dl">
                            <div class="po-side-dl-row">
                                <span class="po-side-label">Dibuat oleh</span>
                                <span class="po-side-value po-side-value-strong">{{ $po->creator_name }}</span>
                            </div>
                            <div class="po-side-dl-row">
                                <span class="po-side-label">Approver</span>
                                <span class="po-side-value">{{ $po->approved_by ?: ($po->approver?->name ?? '-') }}</span>
                            </div>
                            <div class="po-side-dl-row">
                                <span class="po-side-label">Tanggal Approve</span>
                                <span class="po-side-value tabular-nums">
                                    {{ $po->approved_at ? \Carbon\Carbon::parse($po->approved_at)->format('d/m/Y H:i') : '-' }}
                                </span>
                            </div>
                            @if ($po->is_ada_revisi)
                                <div class="po-side-dl-row">
                                    <span class="po-side-label">Total Revisi</span>
                                    <span class="po-side-value tabular-nums">{{ $po->total_revisi_count }} kali</span>
                                </div>
                            @endif
                            <div class="po-side-dl-row">
                                <span class="po-side-label">Email Supplier</span>
                                <span class="po-side-value">
                                    @if ($po->isSentToSupplier())
                                        <span class="po-badge po-badge-sent">Terkirim</span>
                                    @else
                                        <span class="po-badge po-badge-draft">Belum Dikirim</span>
                                    @endif
                                </span>
                            </div>
                            @if ($po->isSentToSupplier() && $po->supplier_email_sent)
                                <div class="po-side-dl-row">
                                    <span class="po-side-label">Tujuan Email</span>
                                    <span class="po-side-value">{{ $po->supplier_email_sent }}</span>
                                </div>
                            @endif
                        </div>
                    </div>

                    {{-- SEKSI 4: CATATAN / INSTRUKSI PO --}}
                    <div class="po-side-section">
                        <div class="po-side-section-header">
                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 8h10M7 12h4m1 8l-4-4H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-3l-4 4z"/></svg>
                            <h4 class="po-side-section-title">Catatan / Instruksi PO</h4>
                        </div>
                        <div>
                            <span class="po-side-label">Catatan Dokumen (Note)</span>
                            @if ($po->catatan_txt)
                                <p class="po-side-note">{{ $po->catatan_txt }}</p>
                            @elseif ($po->tgl_estimasi_datang)
                                <p class="po-side-note">*Mohon dikirim tanggal {{ \Carbon\Carbon::parse($po->tgl_estimasi_datang)->locale('id')->translatedFormat('d F Y') }}</p>
                            @else
                                <span class="po-side-note-muted">Tidak ada catatan khusus.</span>
                            @endif
                        </div>

                        <div class="po-side-subblock">
                            <span class="po-side-label">Catatan Tambahan (Remark)</span>
                            @if ($po->remark_txt)
                                <p class="po-side-note">{{ $po->remark_txt }}</p>
                            @else
                                <span class="po-side-note-muted">-</span>
                            @endif
                        </div>
                    </div>

                </div>
            </aside>

        </div>

    </div> {{-- End .no-print --}}

    {{-- =====================================================================
         6. MODALS PARTIALS
         ===================================================================== --}}
    @include('gudang.po.partials.modal-force-close')
    @include('gudang.po.partials.modal-haccp-po')
    @include('gudang.po.partials.modal-kirim-supplier')
    @include('gudang.po.partials.modal-cancel-delete')

</div>
@endsection

@push('scripts')
    <script>
        window.poConfig = {
            baseUrl: "{{ url('gudang/po') }}"
        };
    </script>
    <script src="{{ asset('js/gudang/po/po-show.js') }}?v={{ file_exists(public_path('js/gudang/po/po-show.js')) ? filemtime(public_path('js/gudang/po/po-show.js')) : time() }}"></script>
@endpush

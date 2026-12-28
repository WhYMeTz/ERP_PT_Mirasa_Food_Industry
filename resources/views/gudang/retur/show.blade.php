@extends('layouts.app')

@section('title', 'Detail Retur Pembelian ' . $retur->retur_no . ' - ERP PT Mirasa')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/gudang/retur/retur-show.css') }}?v={{ file_exists(public_path('css/gudang/retur/retur-show.css')) ? filemtime(public_path('css/gudang/retur/retur-show.css')) : time() }}">
@endpush

@section('content')
@php
    $isCancelled = $retur->status_cd === 'CANCELLED';
    $isRefundTunai = $retur->tindakan_cd === 'REFUND_TUNAI';
    $isRefundSettled = $isRefundTunai && strtoupper((string) ($retur->refund_status ?? '')) === 'SETTLED';
    $canSettleRefund = $isRefundTunai && !$isCancelled && !$isRefundSettled && (Auth::user()?->canCreateRetur() || Auth::user()?->canCreateHutang() || Auth::user()?->canDo('bayar_create'));
    $canVoid = $retur->status_cd === 'COMPLETED' && empty($retur->hutang_id) && !$isRefundSettled && Auth::user()?->canDeleteRetur();
    $hasReceivedReplace = $retur->tindakan_cd === 'REPLACE'
        && (
            in_array(strtoupper((string) ($retur->replace_status ?? '')), ['PARTIAL', 'COMPLETED'], true)
            || $retur->details->where('deleted_st', false)->contains(fn ($d) => (float) ($d->replace_qty_received ?? 0) > 0.0001)
        );
    $canEdit = $retur->status_cd === 'COMPLETED' && empty($retur->hutang_id) && !$isRefundSettled && !$hasReceivedReplace && Auth::user()?->canEditRetur();

    $dppNominal = (float) ($retur->dpp_nominal ?? 0);
    $ppnPersen = (float) ($retur->ppn_persen ?? 0);
    $ppnNominal = (float) ($retur->ppn_nominal ?? 0);
    $pphJenis = $retur->pph_jenis ?? null;
    $pphPersen = (float) ($retur->pph_persen ?? 0);
    $pphNominal = (float) ($retur->pph_nominal ?? 0);
    $totalNominal = (float) ($retur->total_nominal ?? 0);
    if ($dppNominal <= 0 && $totalNominal > 0) {
        $dppNominal = max(0, $totalNominal - $ppnNominal + $pphNominal);
    }

    $totalQtyRetur = (float) $retur->details->sum('retur_qty');
    $itemCount = $retur->details->count();
    $isFromPo = !empty($retur->po_id);
    $canManageLampiran = Auth::user()?->canCreateRetur();

    $replaceStatus = strtoupper((string) ($retur->replace_status ?? 'OPEN'));
    $replaceLabel = match ($replaceStatus) {
        'COMPLETED' => 'Pengganti Lengkap',
        'PARTIAL'   => 'Pengganti Sebagian',
        default     => 'Menunggu Pengganti',
    };
    $replaceBadgeClass = $replaceStatus === 'COMPLETED' ? 'rt-badge-completed' : 'rt-badge-amber';

    $isOpenClaim = !$isCancelled && (
        ($retur->tindakan_cd === 'CREDIT_NOTE' && empty($retur->hutang_id))
        || ($isRefundTunai && !$isRefundSettled)
    );
    $agingBaseDate = $retur->retur_tgl ?? $retur->created_at;
    $agingDays = ($isOpenClaim && $agingBaseDate)
        ? max(0, (int) \Carbon\Carbon::parse($agingBaseDate)->startOfDay()->diffInDays(now()->startOfDay(), false))
        : null;

    $formatQty = static function ($qty): string {
        $val = (float) $qty;
        return fmod($val, 1.0) === 0.0
            ? number_format($val, 0, ',', '.')
            : number_format($val, 2, ',', '.');
    };

    $primarySatuan = $retur->details->first()?->barang?->satuanDasar?->satuan_nm ?? 'Unit';
    $allSameSatuan = $retur->details->pluck('barang.satuanDasar.satuan_nm')->filter()->unique()->count() <= 1;

    $headerAlasan = trim((string) ($retur->alasan_txt ?? ''));
    $uniqueDetailAlasan = $retur->details->pluck('alasan_reject')
        ->map(static fn ($val) => trim((string) $val))
        ->filter()
        ->unique();
    $displayAlasanUtama = $headerAlasan !== '' ? $headerAlasan : $uniqueDetailAlasan->implode(', ');
    $hasMultipleDetailAlasan = $uniqueDetailAlasan->count() > 1;

    $createdAtFormatted = $retur->created_dt
        ? \Carbon\Carbon::parse($retur->created_dt)->format('d/m/Y H:i')
        : ($retur->created_at ? \Carbon\Carbon::parse($retur->created_at)->format('d/m/Y H:i') : '-');
    $updatedAtFormatted = $retur->updated_dt
        ? \Carbon\Carbon::parse($retur->updated_dt)->format('d/m/Y H:i')
        : ($retur->updated_at ? \Carbon\Carbon::parse($retur->updated_at)->format('d/m/Y H:i') : '-');
@endphp

<div class="rt-show-wrapper">

    {{-- KOP SURAT CETAK (PRINT-ONLY) --}}
    <div class="print-only rt-print-kop">
        <div class="rt-print-kop-row">
            <div>
                <h2 class="rt-print-company">PT. MIRASA FOOD INDUSTRY</h2>
                <p class="rt-print-address">
                    Pabrik Pengolahan F&amp;B Singkong &bull; Jl. Munggur No. 2 Ambartawang, Magelang
                </p>
            </div>
            <div class="rt-print-doc-meta">
                <strong class="rt-print-doc-title">SURAT JALAN PENGEMBALIAN BARANG (RETUR)</strong>
                <span class="rt-print-doc-no text-mono">{{ $retur->retur_no }}</span>
            </div>
        </div>
    </div>

    {{-- 1. BREADCRUMB --}}
    <nav class="rt-breadcrumb no-print" aria-label="Breadcrumb">
        <a href="{{ route('gudang.retur.index') }}">Gudang &amp; Logistik</a>
        <span class="breadcrumb-separator">/</span>
        <a href="{{ route('gudang.retur.index') }}">Retur Pembelian</a>
        <span class="breadcrumb-separator">/</span>
        <span class="breadcrumb-current">{{ $retur->retur_no }}</span>
    </nav>

    {{-- 2. HEADER BAR --}}
    <div class="rt-header-bar no-print">
        <div class="rt-header-info">
            <div class="rt-header-title">
                <a href="{{ route('gudang.retur.index') }}"
                   class="rt-back-link"
                   aria-label="Kembali ke daftar retur pembelian"
                   title="Kembali ke Daftar Retur">
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                    </svg>
                </a>

                <h1>{{ $retur->retur_no }}</h1>

                <div class="rt-header-pills">
                    @if ($isCancelled)
                        <span class="rt-badge rt-badge-cancelled">CANCELLED</span>
                    @else
                        <span class="rt-badge rt-badge-completed">COMPLETED</span>
                    @endif

                    <span class="rt-badge {{ $isFromPo ? 'rt-badge-sky' : 'rt-badge-neutral' }}">
                        {{ $isFromPo ? 'Dari PO Terkait' : 'Non-PO' }}
                    </span>

                    <span class="rt-badge rt-badge-neutral">
                        {{ $retur->tindakan_label }}
                    </span>

                    @if ($retur->tindakan_cd === 'CREDIT_NOTE' && !$isCancelled)
                        @if (!empty($retur->hutang_id))
                            <span class="rt-badge rt-badge-completed">Sudah Potong Hutang</span>
                        @else
                            <span class="rt-badge rt-badge-amber">Belum Diklaim</span>
                            @if ($agingDays !== null)
                                <span class="rt-badge rt-badge-aging">Menunggu {{ $agingDays }} hari</span>
                            @endif
                        @endif
                    @elseif ($isRefundTunai && !$isCancelled)
                        @if ($isRefundSettled)
                            <span class="rt-badge rt-badge-completed">Refund Lunas</span>
                        @else
                            <span class="rt-badge rt-badge-amber">Menunggu Refund</span>
                            @if ($agingDays !== null)
                                <span class="rt-badge rt-badge-aging">Menunggu {{ $agingDays }} hari</span>
                            @endif
                        @endif
                    @elseif ($retur->tindakan_cd === 'REPLACE' && !$isCancelled)
                        <span class="rt-badge {{ $replaceBadgeClass }}">{{ $replaceLabel }}</span>
                    @endif
                </div>
            </div>
        </div>

        <div class="rt-header-actions">
            @if ($canSettleRefund)
                <button type="button"
                        onclick="openSettleRefundModal()"
                        class="btn-pill-outline">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>Catat Penerimaan Refund</span>
                </button>
            @endif

            <button type="button" id="btnPrintSuratJalanRetur" class="btn-pill-outline">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                <span>Cetak Surat Jalan Retur</span>
            </button>

            <button type="button" onclick="openReturBeritaAcaraModal({{ $retur->retur_id }}, @json($retur->retur_no))" class="btn-pill-outline">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                <span>Cetak Berita Acara Retur</span>
            </button>

            @if ($canEdit)
                <a href="{{ route('gudang.retur.edit', $retur->retur_id) }}" class="btn-pill-outline">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                    <span>Edit Retur</span>
                </a>
            @endif

            @if ($canVoid)
                <button type="button"
                        onclick="openVoidReturModal({{ $retur->retur_id }}, @json($retur->retur_no))"
                        class="btn-pill-danger">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                    <span>Batalkan / Void Retur</span>
                </button>
            @endif
        </div>
    </div>

    {{-- BANNER STATUS CANCELLED --}}
    @if ($isCancelled)
        <div class="rt-alert-banner no-print" role="status">
            <div class="rt-alert-inner">
                <div class="rt-alert-icon">
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                </div>
                <div>
                    <h4 class="rt-alert-title">Dokumen Retur Pembelian Telah Dibatalkan (VOID)</h4>
                    <p class="rt-alert-desc">
                        Stok fisik batch telah dikembalikan ke gudang asal dan penyesuaian kuota PO (bila metode Replace) sudah dipulihkan.
                    </p>
                </div>
            </div>
        </div>
    @endif

    {{-- 3. 4 KPI METRIC CARDS --}}
    <div class="rt-metrics-grid">
        {{-- KPI 1: Total Nilai Retur --}}
        <div class="rt-metric-card">
            <div class="rt-metric-top">
                <div class="rt-metric-header-left">
                    <span class="rt-metric-icon">
                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </span>
                    <span class="rt-metric-label">Total Nilai Retur</span>
                </div>
            </div>
            <div class="rt-metric-value">Rp {{ number_format(round($totalNominal), 0, ',', '.') }}</div>
            <div class="rt-metric-footer tabular-nums">
                DPP Rp {{ number_format(round($dppNominal), 0, ',', '.') }}
                @if ($ppnNominal > 0)
                    &middot; PPN Rp {{ number_format(round($ppnNominal), 0, ',', '.') }}
                @endif
                @if ($pphNominal > 0)
                    &middot; PPh -Rp {{ number_format(round($pphNominal), 0, ',', '.') }}
                @endif
                &middot; {{ $itemCount }} item
            </div>
        </div>

        {{-- KPI 2: Total Fisik Diretur --}}
        <div class="rt-metric-card">
            <div class="rt-metric-top">
                <div class="rt-metric-header-left">
                    <span class="rt-metric-icon">
                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                        </svg>
                    </span>
                    <span class="rt-metric-label">Total Fisik Diretur</span>
                </div>
            </div>
            <div class="rt-metric-value tabular-nums">
                {{ $formatQty($totalQtyRetur) }}
                <span class="rt-metric-unit">{{ $allSameSatuan ? $primarySatuan : 'Unit' }}</span>
            </div>
            <div class="rt-metric-footer tabular-nums">
                {{ $itemCount }} baris item keluar dari gudang
            </div>
        </div>

        {{-- KPI 3: Metode Penyelesaian --}}
        <div class="rt-metric-card">
            <div class="rt-metric-top">
                <div class="rt-metric-header-left">
                    <span class="rt-metric-icon">
                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </span>
                    <span class="rt-metric-label">Metode Penyelesaian</span>
                </div>
            </div>
            <div class="rt-metric-value rt-metric-value-sm">
                {{ $retur->tindakan_label }}
            </div>
            <div class="rt-metric-footer">
                @if ($isCancelled)
                    Dokumen dibatalkan (void)
                @elseif ($retur->tindakan_cd === 'CREDIT_NOTE')
                    @if (!empty($retur->hutang_id))
                        <span class="rt-metric-footer-emerald">Sudah potong faktur {{ $retur->hutang?->hutang_no ?? ('#' . $retur->hutang_id) }}</span>
                    @else
                        <span class="rt-metric-footer-amber">Menunggu klaim ke faktur hutang</span>
                    @endif
                @elseif ($retur->tindakan_cd === 'REPLACE')
                    <span class="{{ $replaceStatus === 'COMPLETED' ? 'rt-metric-footer-emerald' : 'rt-metric-footer-amber' }}">{{ $replaceLabel }}</span>
                @else
                    @if ($isRefundSettled)
                        <span class="rt-metric-footer-emerald">Refund lunas diterima ({{ $retur->refund_tgl ? $retur->refund_tgl->format('d/m/Y') : '-' }})</span>
                    @else
                        <span class="rt-metric-footer-amber">Menunggu penerimaan dana dari supplier</span>
                    @endif
                @endif
            </div>
        </div>

        {{-- KPI 4: Tanggal & Gudang Asal --}}
        <div class="rt-metric-card">
            <div class="rt-metric-top">
                <div class="rt-metric-header-left">
                    <span class="rt-metric-icon">
                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                        </svg>
                    </span>
                    <span class="rt-metric-label">Tanggal &amp; Gudang Asal</span>
                </div>
            </div>
            <div class="rt-metric-value rt-metric-value-sm tabular-nums">
                {{ $retur->retur_tgl ? $retur->retur_tgl->format('d/m/Y') : '-' }}
            </div>
            <div class="rt-metric-footer">
                <span class="rt-metric-footer-strong">{{ $retur->gudang?->gudang_nm ?? '-' }}</span>
                @if ($retur->gudang?->gudang_cd)
                    <span class="text-mono">({{ $retur->gudang->gudang_cd }})</span>
                @endif
            </div>
        </div>
    </div>

    {{-- 4. WORKSPACE GRID 2 KOLOM --}}
    <div class="rt-workspace-grid">

        {{-- KOLOM KIRI --}}
        <div class="rt-main-column">

            {{-- CARD 1: RINCIAN ITEM FISIK YANG DIRETUR & BREAKDOWN FINANSIAL --}}
            <div class="rt-card">
                <div class="rt-card-header">
                    <h3 class="rt-card-title">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                        <span>Rincian Item Fisik yang Diretur</span>
                        <span class="rt-card-subtitle">({{ $itemCount }} baris)</span>
                    </h3>
                </div>

                <div class="rt-table-responsive">
                    <table class="rt-table">
                        <thead>
                            <tr>
                                <th class="col-no">No</th>
                                <th>Barang / Komoditas</th>
                                <th>Batch &amp; Grade</th>
                                <th class="col-right">Qty Retur</th>
                                <th class="col-right">Harga Satuan</th>
                                <th class="col-right">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($retur->details as $index => $item)
                                @php
                                    $itemAlasan = trim((string) ($item->alasan_reject ?? ''));
                                    $showItemAlasan = $itemAlasan !== '' && (
                                        ($headerAlasan !== '' && $itemAlasan !== $headerAlasan)
                                        || ($headerAlasan === '' && $hasMultipleDetailAlasan)
                                    );
                                    $itemCatatan = trim((string) ($item->catatan_txt ?? ''));
                                @endphp
                                <tr>
                                    <td class="col-no tabular-nums">{{ $index + 1 }}</td>
                                    <td>
                                        <span class="rt-item-name">{{ $item->barang?->barang_nm ?? '-' }}</span>
                                        <div class="rt-item-code text-mono">{{ $item->barang?->barang_cd ?? '-' }}</div>
                                        @if ($showItemAlasan)
                                            <div class="rt-cell-sub">Alasan: {{ $itemAlasan }}</div>
                                        @endif
                                        @if ($itemCatatan !== '')
                                            <div class="rt-cell-sub">{{ $itemCatatan }}</div>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="rt-batch-wrap">
                                            <span class="rt-badge rt-badge-neutral text-mono">{{ $item->batch_no }}</span>
                                            @if (!empty($item->grade_cd))
                                                <span class="rt-badge rt-badge-grade">Grade {{ $item->grade_cd }}</span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="col-right">
                                        <span class="rt-qty-val tabular-nums">{{ $formatQty($item->retur_qty) }}</span>
                                        <span class="rt-unit-sub">{{ $item->barang?->satuanDasar?->satuan_nm ?? '-' }}</span>
                                        @if ($retur->tindakan_cd === 'REPLACE' && !$isCancelled)
                                            <div class="rt-cell-sub tabular-nums">
                                                Pengganti: {{ $formatQty($item->replace_qty_received ?? 0) }} / {{ $formatQty($item->retur_qty) }}
                                            </div>
                                        @endif
                                    </td>
                                    <td class="col-right text-mono">
                                        Rp {{ number_format((float) $item->harga_satuan, 0, ',', '.') }}
                                    </td>
                                    <td class="col-right rt-subtotal-val text-mono">
                                        Rp {{ number_format((float) $item->subtotal_nominal, 0, ',', '.') }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- BREAKDOWN FINANSIAL --}}
                <div class="rt-items-footer-bar">
                    <div class="rt-items-footer-meta">
                        <div class="rt-footer-meta-title">Ringkasan Nilai Retur</div>
                        <div class="rt-footer-meta-list">
                            <span>{{ $itemCount }} baris item diretur</span>
                            <span>Metode: {{ $retur->tindakan_label }}</span>
                            <span>Seluruh nominal dalam Rupiah (IDR)</span>
                        </div>
                    </div>

                    <div class="rt-financial-breakdown">
                        <div class="rt-breakdown-row">
                            <span>DPP Retur</span>
                            <strong>Rp {{ number_format(round($dppNominal), 0, ',', '.') }}</strong>
                        </div>

                        @if ($ppnNominal > 0 || $ppnPersen > 0 || ($pphNominal <= 0 && $pphPersen <= 0))
                            <div class="rt-breakdown-row">
                                <span>PPN (+){{ $ppnPersen > 0 ? ' (' . number_format($ppnPersen, 2, ',', '.') . '%)' : '' }}</span>
                                <strong>Rp {{ number_format(round($ppnNominal), 0, ',', '.') }}</strong>
                            </div>
                        @endif

                        @if ($pphNominal > 0 || $pphPersen > 0)
                            <div class="rt-breakdown-row">
                                <span>
                                    PPh (-)
                                    @if (!empty($pphJenis) || $pphPersen > 0)
                                        ({{ trim(($pphJenis ? $pphJenis . ' ' : '') . ($pphPersen > 0 ? number_format($pphPersen, 2, ',', '.') . '%' : '')) }})
                                    @endif
                                </span>
                                <strong style="color: #dc2626;">- Rp {{ number_format(round($pphNominal), 0, ',', '.') }}</strong>
                            </div>
                        @endif

                        <div class="rt-breakdown-grand-total">
                            <span>Total Nilai Retur</span>
                            <strong>Rp {{ number_format(round($totalNominal), 0, ',', '.') }}</strong>
                        </div>
                    </div>
                </div>
            </div>

            {{-- CARD 2: SEGMENTED TABS (MUTASI STOK & DOKUMEN TERKAIT) --}}
            <div class="rt-card no-print">
                <div class="rt-tabs-header">
                    <div class="rt-segmented-tabs" role="tablist" aria-label="Mutasi Stok dan Dokumen Terkait">
                        <button type="button"
                                class="rt-tab-btn active"
                                role="tab"
                                aria-selected="true"
                                data-tab-target="mutasi">
                            <span>Mutasi Stok</span>
                            <span class="rt-tab-count">{{ $stokLedgers->count() }}</span>
                        </button>
                        <button type="button"
                                class="rt-tab-btn"
                                role="tab"
                                aria-selected="false"
                                data-tab-target="dokumen">
                            <span>Dokumen Terkait</span>
                        </button>
                    </div>
                </div>

                {{-- TAB PANEL 1: MUTASI STOK --}}
                <div class="rt-tab-panel active" data-tab-panel="mutasi" role="tabpanel">
                    @if ($stokLedgers->isNotEmpty())
                        <div class="rt-table-responsive">
                            <table class="rt-table">
                                <thead>
                                    <tr>
                                        <th>Jenis</th>
                                        <th>Barang</th>
                                        <th>Batch &amp; Grade</th>
                                        <th class="col-right">Qty</th>
                                        <th class="col-right">Saldo Akhir</th>
                                        <th>Waktu</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($stokLedgers as $ledger)
                                        @php
                                            $isIn = strtoupper((string) $ledger->tipe_transaksi_cd) === 'IN';
                                        @endphp
                                        <tr>
                                            <td>
                                                <span class="rt-badge {{ $isIn ? 'rt-badge-completed' : 'rt-badge-cancelled' }}">
                                                    {{ strtoupper((string) $ledger->tipe_transaksi_cd) }}
                                                </span>
                                            </td>
                                            <td>
                                                <span class="rt-item-name">{{ $ledger->barang?->barang_nm ?? '-' }}</span>
                                                <div class="rt-item-code text-mono">{{ $ledger->barang?->barang_cd ?? '-' }}</div>
                                            </td>
                                            <td>
                                                <div class="rt-batch-wrap">
                                                    <span class="rt-badge rt-badge-neutral text-mono">{{ $ledger->batch_no ?: '-' }}</span>
                                                    @if (!empty($ledger->grade_cd))
                                                        <span class="rt-badge rt-badge-grade">Grade {{ $ledger->grade_cd }}</span>
                                                    @endif
                                                </div>
                                            </td>
                                            <td class="col-right text-mono {{ $isIn ? 'rt-qty-in' : 'rt-qty-out' }}">
                                                {{ $isIn ? '+' : '-' }}{{ $formatQty(abs((float) $ledger->qty)) }}
                                                <span class="rt-unit-sub">{{ $ledger->barang?->satuanDasar?->satuan_nm ?? '' }}</span>
                                            </td>
                                            <td class="col-right text-mono">
                                                <strong>{{ $formatQty($ledger->saldoakhir_qty) }}</strong>
                                            </td>
                                            <td>
                                                <div class="tabular-nums">{{ $ledger->transaksi_tgl ? $ledger->transaksi_tgl->format('d/m/Y H:i') : '-' }}</div>
                                                @if (!empty($ledger->keterangan_txt))
                                                    <div class="rt-cell-sub">{{ $ledger->keterangan_txt }}</div>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="rt-empty-compact">
                            <div class="rt-empty-icon">
                                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                            </div>
                            <div>
                                <span class="rt-empty-title">Belum ada catatan mutasi stok</span>
                                <p class="rt-empty-desc">Pergerakan stok OUT saat retur dan IN saat pembatalan (void) akan tercatat pada kartu stok di sini.</p>
                            </div>
                        </div>
                    @endif
                </div>

                {{-- TAB PANEL 2: DOKUMEN TERKAIT --}}
                <div class="rt-tab-panel" data-tab-panel="dokumen" role="tabpanel">
                    <div class="rt-related-list">
                        {{-- PO Asal --}}
                        <div class="rt-related-row">
                            <div class="rt-related-info">
                                <span class="rt-related-label">Purchase Order (PO) Asal</span>
                                @if ($retur->po)
                                    <a href="{{ route('gudang.po.show', $retur->po_id) }}" class="rt-link-code">
                                        {{ $retur->po->po_no }}
                                    </a>
                                    <span class="rt-related-meta">
                                        Status PO: {{ $retur->po->status_cd }}
                                        @if ($retur->po->po_tgl)
                                            &middot; Tgl {{ \Carbon\Carbon::parse($retur->po->po_tgl)->format('d/m/Y') }}
                                        @endif
                                    </span>
                                @else
                                    <span class="rt-related-empty">Non-PO (Pembelian Langsung / Bebas)</span>
                                @endif
                            </div>
                            @if ($retur->po)
                                <a href="{{ route('gudang.po.show', $retur->po_id) }}" class="btn-table-sm">Buka PO</a>
                            @endif
                        </div>

                        {{-- GRN Asal --}}
                        <div class="rt-related-row">
                            <div class="rt-related-info">
                                <span class="rt-related-label">Penerimaan Barang (GRN) Asal</span>
                                @if (!empty($retur->terima_id))
                                    <a href="{{ route('gudang.terima.show', $retur->terima_id) }}" class="rt-link-code">
                                        {{ $retur->terima?->terima_no ?? ('GRN #' . $retur->terima_id) }}
                                    </a>
                                    <span class="rt-related-meta">
                                        @if ($retur->terima?->terima_tgl)
                                            Diterima {{ \Carbon\Carbon::parse($retur->terima->terima_tgl)->format('d/m/Y') }}
                                        @endif
                                        @if ($retur->terima?->suratjalan_no)
                                            &middot; SJ: {{ $retur->terima->suratjalan_no }}
                                        @endif
                                    </span>
                                @else
                                    <span class="rt-related-empty">Tidak terikat langsung ke dokumen GRN</span>
                                @endif
                            </div>
                            @if (!empty($retur->terima_id))
                                <a href="{{ route('gudang.terima.show', $retur->terima_id) }}" class="btn-table-sm">Buka GRN</a>
                            @endif
                        </div>

                        {{-- Faktur Hutang --}}
                        <div class="rt-related-row">
                            <div class="rt-related-info">
                                <span class="rt-related-label">Faktur Pembelian (Potong Hutang)</span>
                                @if (!empty($retur->hutang_id))
                                    <a href="{{ route('keuangan.hutang.show', $retur->hutang_id) }}" class="rt-link-code">
                                        {{ $retur->hutang?->hutang_no ?? ('Faktur #' . $retur->hutang_id) }}
                                    </a>
                                    <span class="rt-related-meta">
                                        Status: {{ $retur->hutang?->status_pembayaran ?? 'TERKLAIM' }}
                                    </span>
                                @elseif ($retur->tindakan_cd === 'CREDIT_NOTE' && !$isCancelled)
                                    <span class="rt-badge rt-badge-amber">Belum Diklaim ke Faktur</span>
                                    <span class="rt-related-meta">Nilai retur akan memotong tagihan saat faktur pembelian diterbitkan.</span>
                                @else
                                    <span class="rt-related-empty">
                                        @if ($isCancelled)
                                            Tidak berlaku (dokumen retur dibatalkan).
                                        @elseif ($retur->tindakan_cd === 'REPLACE')
                                            Metode Replace tidak memotong faktur hutang.
                                        @else
                                            Metode Refund Tunai diselesaikan di luar faktur hutang.
                                        @endif
                                    </span>
                                @endif
                            </div>
                            @if (!empty($retur->hutang_id))
                                <a href="{{ route('keuangan.hutang.show', $retur->hutang_id) }}" class="btn-table-sm">Buka Faktur</a>
                            @endif
                        </div>

                        @if ($isRefundTunai)
                            <div class="rt-related-row">
                                <div class="rt-related-info">
                                    <span class="rt-related-label">Pelunasan Refund Tunai / Transfer</span>
                                    @if ($isRefundSettled)
                                        <span class="rt-badge rt-badge-completed">Refund Lunas</span>
                                        <span class="rt-related-meta">
                                            Tgl: {{ $retur->refund_tgl ? $retur->refund_tgl->format('d/m/Y') : '-' }}
                                            &middot; Kas/Bank: {{ $retur->refundKasBank?->nama_akun ?? '-' }}
                                            &middot; Nominal: Rp {{ number_format((float) ($retur->refund_nominal ?? 0), 0, ',', '.') }}
                                            @if (!empty($retur->refund_ref_no))
                                                &middot; Ref: {{ $retur->refund_ref_no }}
                                            @endif
                                        </span>
                                    @elseif (!$isCancelled)
                                        <span class="rt-badge rt-badge-amber">Menunggu Refund</span>
                                        <span class="rt-related-meta">Dana pengembalian dari supplier belum dicatat masuk ke Kas/Bank.</span>
                                    @else
                                        <span class="rt-related-empty">Tidak berlaku (dokumen retur dibatalkan).</span>
                                    @endif
                                </div>
                                @if ($isRefundSettled && !empty($retur->refund_jurnal_id))
                                    <a href="{{ route('keuangan.jurnal.show', $retur->refund_jurnal_id) }}" class="btn-table-sm">Buka Jurnal</a>
                                @elseif ($canSettleRefund)
                                    <button type="button" onclick="openSettleRefundModal()" class="btn-table-sm">Catat Refund</button>
                                @endif
                            </div>
                        @endif

                        @if ($retur->tindakan_cd === 'REPLACE' && !$isCancelled)
                            <div class="rt-related-row">
                                <div class="rt-related-info">
                                    <span class="rt-related-label">Pelacakan Barang Pengganti (Replace)</span>
                                    <span class="rt-badge {{ $replaceBadgeClass }}">{{ $replaceLabel }}</span>
                                    <span class="rt-related-meta">
                                        @php
                                            $totalReplacedQty = (float) $retur->details->sum('replace_qty_received');
                                        @endphp
                                        Diterima kembali: {{ $formatQty($totalReplacedQty) }} / {{ $formatQty($totalQtyRetur) }}
                                    </span>
                                </div>
                                @if (!empty($retur->po_id))
                                    <a href="{{ route('gudang.po.show', $retur->po_id) }}" class="btn-table-sm">Lihat PO</a>
                                @endif
                            </div>
                        @endif

                        <div class="rt-related-row rt-lampiran-row">
                            <div class="rt-related-info rt-lampiran-info">
                                <span class="rt-related-label">Bukti Foto / Scan SJ Retur</span>
                                @if (!empty($retur->lampiran_path))
                                    @php
                                        $lampiranExt = strtolower(pathinfo($retur->lampiran_path, PATHINFO_EXTENSION));
                                        $isImageLampiran = in_array($lampiranExt, ['jpg', 'jpeg', 'png', 'webp'], true);
                                        $lampiranUrl = asset('storage/' . $retur->lampiran_path);
                                    @endphp
                                    <div class="rt-lampiran-preview-wrap">
                                        @if ($isImageLampiran)
                                            <a href="{{ $lampiranUrl }}" target="_blank" rel="noopener" class="rt-lampiran-thumb-link">
                                                <img src="{{ $lampiranUrl }}" alt="Lampiran {{ $retur->retur_no }}" class="rt-lampiran-thumb">
                                            </a>
                                        @endif
                                        <div class="rt-lampiran-meta">
                                            <span class="rt-related-value text-mono">{{ basename($retur->lampiran_path) }}</span>
                                            <div class="rt-lampiran-actions">
                                                <a href="{{ $lampiranUrl }}" target="_blank" rel="noopener" class="btn-table-sm">Buka Lampiran</a>
                                                @if ($canManageLampiran)
                                                    <button type="button" onclick="openDeleteLampiranModal()" class="btn-table-sm btn-table-danger">Hapus</button>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                @else
                                    <span class="rt-related-empty">Belum ada lampiran bukti foto atau scan dokumen retur.</span>
                                @endif

                                @if ($canManageLampiran)
                                    <form method="POST"
                                        action="{{ route('gudang.retur.lampiran.upload', $retur->retur_id) }}"
                                        enctype="multipart/form-data"
                                        class="rt-lampiran-upload-form">
                                        @csrf
                                        <input type="file"
                                            name="lampiran"
                                            accept=".jpg,.jpeg,.png,.webp,.pdf"
                                            required
                                            class="rt-lampiran-file-input">
                                        <button type="submit" class="btn-table-sm">
                                            {{ !empty($retur->lampiran_path) ? 'Ganti Lampiran' : 'Unggah Lampiran' }}
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- CARD 3: RIWAYAT AUDIT RETUR --}}
            <div class="rt-card no-print">
                <div class="rt-card-header">
                    <h3 class="rt-card-title">
                        <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <span>Riwayat Audit Retur</span>
                    </h3>
                </div>
                <div class="rt-audit-list">
                    @php
                        $auditLogs = $retur->relationLoaded('auditLogs') ? $retur->auditLogs : collect();
                    @endphp
                    @forelse ($auditLogs as $log)
                        @php
                            $aksiLabel = match ($log->aksi) {
                                'CREATED'               => 'Dokumen Dibuat',
                                'REFUND_SETTLED'        => 'Refund Diterima',
                                'VOIDED'                => 'Dokumen Dibatalkan',
                                'LAMPIRAN_UPDATED'      => 'Lampiran Diperbarui',
                                'REPLACE_UPDATED'       => 'Status Pengganti Diperbarui',
                                'CLAIMED_TO_HUTANG'     => 'Ditautkan ke Hutang',
                                'UNCLAIMED_FROM_HUTANG' => 'Dilepas dari Hutang',
                                default                 => $log->aksi,
                            };
                        @endphp
                        <div class="rt-audit-item">
                            <div class="rt-audit-dot" aria-hidden="true"></div>
                            <div class="rt-audit-content">
                                <div class="rt-audit-top">
                                    <span class="rt-badge rt-badge-neutral">{{ $aksiLabel }}</span>
                                    <span class="rt-audit-time tabular-nums">
                                        {{ $log->created_at ? $log->created_at->format('d/m/Y H:i') : '-' }}
                                    </span>
                                </div>
                                @if (!empty($log->catatan))
                                    <div class="rt-audit-note">{{ $log->catatan }}</div>
                                @endif
                                <div class="rt-audit-actor">Oleh: {{ $log->user_name }}</div>
                            </div>
                        </div>
                    @empty
                        <div class="rt-audit-empty">Belum ada catatan aktivitas audit untuk dokumen ini.</div>
                    @endforelse
                </div>
            </div>

            {{-- AREA TANDA TANGAN (PRINT-ONLY) --}}
            <div class="print-only rt-sign-card">
                <div class="rt-sign-intro">
                    Dokumen ini sah sebagai tanda pengembalian fisik barang cacat/rusak dari Gudang PT. Mirasa Food Industry kepada Supplier.
                </div>
                <div class="rt-sign-grid">
                    <div>
                        <div class="rt-sign-role">Yang Mengeluarkan (Gudang/QC)</div>
                        <div class="rt-sign-line">( {{ $retur->creator_name }} )</div>
                    </div>
                    <div>
                        <div class="rt-sign-role">Yang Membawa / Ekspedisi Supplier</div>
                        <div class="rt-sign-line">( Sopir / Driver Supplier )</div>
                    </div>
                    <div>
                        <div class="rt-sign-role">Mengetahui (Purchasing / Manager)</div>
                        <div class="rt-sign-line">( Kepala Bagian )</div>
                    </div>
                </div>
            </div>

        </div>

        {{-- KOLOM KANAN: 1 STICKY SIDEBAR CARD BER-DIVIDER --}}
        <aside class="rt-side-column no-print">
            <div class="rt-side-card">

                {{-- SEKSI 1: SUPPLIER & DOKUMEN SUMBER --}}
                <div class="rt-side-section">
                    <div class="rt-side-section-header">
                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                        <h4 class="rt-side-section-title">Supplier &amp; Dokumen Sumber</h4>
                    </div>
                    <span class="rt-side-primary-name">{{ $retur->supplier?->supplier_nm ?? '-' }}</span>
                    @if ($retur->supplier?->supplier_cd)
                        <span class="rt-side-code text-mono">{{ $retur->supplier->supplier_cd }}</span>
                    @endif

                    <div class="rt-side-dl">
                        <div class="rt-side-dl-row">
                            <span class="rt-side-label">Gudang Asal</span>
                            <span class="rt-side-value rt-side-value-strong">{{ $retur->gudang?->gudang_nm ?? '-' }}</span>
                        </div>
                        <div class="rt-side-dl-row">
                            <span class="rt-side-label">No. Surat Jalan Asal</span>
                            <span class="rt-side-value text-mono">{{ $retur->suratjalan_supplier_no ?: '-' }}</span>
                        </div>
                        <div class="rt-side-dl-row">
                            <span class="rt-side-label">Sumber Retur</span>
                            <span class="rt-side-value">{{ $isFromPo ? 'Dari PO Terkait' : 'Non-PO' }}</span>
                        </div>
                        <div class="rt-side-dl-row">
                            <span class="rt-side-label">Ref. PO</span>
                            <span class="rt-side-value">
                                @if ($retur->po)
                                    <a href="{{ route('gudang.po.show', $retur->po_id) }}" class="rt-side-link">{{ $retur->po->po_no }}</a>
                                @else
                                    <span>-</span>
                                @endif
                            </span>
                        </div>
                        <div class="rt-side-dl-row">
                            <span class="rt-side-label">Ref. GRN</span>
                            <span class="rt-side-value">
                                @if (!empty($retur->terima_id))
                                    <a href="{{ route('gudang.terima.show', $retur->terima_id) }}" class="rt-side-link">
                                        {{ $retur->terima?->terima_no ?? ('GRN #' . $retur->terima_id) }}
                                    </a>
                                @else
                                    <span>-</span>
                                @endif
                            </span>
                        </div>
                    </div>
                </div>

                {{-- SEKSI 2: ALASAN RETUR / PENOLAKAN --}}
                <div class="rt-side-section">
                    <div class="rt-side-section-header">
                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        <h4 class="rt-side-section-title">Alasan Retur / Penolakan</h4>
                    </div>
                    @if ($displayAlasanUtama !== '')
                        <p class="rt-side-note">{{ $displayAlasanUtama }}</p>
                    @else
                        <span class="rt-side-note-muted">Tidak ada catatan tambahan.</span>
                    @endif
                </div>

                {{-- SEKSI 3: METADATA & AUDIT TRAIL --}}
                <div class="rt-side-section">
                    <div class="rt-side-section-header">
                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <h4 class="rt-side-section-title">Metadata &amp; Audit Trail</h4>
                    </div>

                    <div class="rt-side-dl">
                        <div class="rt-side-dl-row">
                            <span class="rt-side-label">Dibuat oleh</span>
                            <span class="rt-side-value tabular-nums">
                                <span class="rt-side-value-strong">{{ $retur->creator_name }}</span>
                                <div class="rt-cell-sub">{{ $createdAtFormatted }}</div>
                            </span>
                        </div>
                        @if (!empty($retur->updated_by))
                            <div class="rt-side-dl-row">
                                <span class="rt-side-label">Diubah oleh</span>
                                <span class="rt-side-value tabular-nums">
                                    <span>{{ $retur->updater_name }}</span>
                                    <div class="rt-cell-sub">{{ $updatedAtFormatted }}</div>
                                </span>
                            </div>
                        @endif
                        <div class="rt-side-dl-row">
                            <span class="rt-side-label">Status Dokumen</span>
                            <span class="rt-side-value rt-side-value-strong">{{ $retur->status_cd }}</span>
                        </div>
                    </div>
                </div>

                {{-- SEKSI 4: AKSI CEPAT --}}
                <div class="rt-side-section">
                    <div class="rt-side-section-header">
                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                        <h4 class="rt-side-section-title">Aksi Cepat</h4>
                    </div>

                    <div class="rt-side-cta-stack">
                        @if ($canSettleRefund)
                            <button type="button"
                                    onclick="openSettleRefundModal()"
                                    class="btn-pill-outline btn-full-width">
                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                <span>Catat Penerimaan Refund</span>
                            </button>
                        @endif

                        <button type="button" onclick="openReturBeritaAcaraModal({{ $retur->retur_id }}, @json($retur->retur_no))" class="btn-pill-outline btn-full-width">
                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                            <span>Cetak Berita Acara Retur</span>
                        </button>

                        @if ($canEdit)
                            <a href="{{ route('gudang.retur.edit', $retur->retur_id) }}" class="btn-pill-outline btn-full-width">
                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                <span>Edit Retur</span>
                            </a>
                        @endif

                        @if ($canVoid)
                            <button type="button"
                                    onclick="openVoidReturModal({{ $retur->retur_id }}, @json($retur->retur_no))"
                                    class="btn-pill-danger btn-full-width">
                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                <span>Batalkan / Void Retur</span>
                            </button>
                        @elseif ($isCancelled)
                            <div class="rt-side-info-box">
                                Dokumen retur sudah berstatus CANCELLED dan tidak dapat diubah lagi.
                            </div>
                        @elseif (!empty($retur->hutang_id))
                            <div class="rt-side-info-box">
                                Dokumen retur sudah diklaim ke faktur hutang sehingga tidak dapat di-void.
                            </div>
                        @elseif ($isRefundSettled)
                            <div class="rt-side-info-box">
                                Penerimaan refund tunai sudah tercatat (SETTLED) sehingga dokumen tidak dapat di-void.
                            </div>
                        @endif
                    </div>
                </div>

            </div>
        </aside>

    </div>

</div>

@include('gudang.retur.partials.modal-void-retur')
@include('gudang.retur.partials.modal-settle-refund')
@include('gudang.retur.partials.modal-delete-lampiran')
@include('gudang.retur.partials.modal-preview-berita-acara')
@endsection

@push('scripts')
    <script>
        window.returShowConfig = {
            voidBaseUrl: @json(url('/gudang/retur'))
        };
    </script>
    <script src="{{ asset('js/gudang/retur/retur-show.js') }}?v={{ file_exists(public_path('js/gudang/retur/retur-show.js')) ? filemtime(public_path('js/gudang/retur/retur-show.js')) : time() }}"></script>
@endpush

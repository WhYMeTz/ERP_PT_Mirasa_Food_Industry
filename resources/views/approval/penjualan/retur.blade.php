@extends('layouts.executive')

@section('title', 'Retur & Pemusnahan - Portal Atasan')

@section('content')
@php
    $baseRoute = 'gudang.po.approval_center.retur_penjualan';
    $periodText = match ($preset) {
        'ALL'        => 'Semua Tanggal',
        'TODAY'      => 'Hari Ini',
        '7D'         => '7 Hari Terakhir',
        '30D'        => '30 Hari Terakhir',
        'MONTH'      => 'Bulan Ini',
        'LAST_MONTH' => 'Bulan Lalu',
        default      => ($dateFrom && $dateTo)
            ? \Carbon\Carbon::parse($dateFrom)->translatedFormat('d M') . ' - ' . \Carbon\Carbon::parse($dateTo)->translatedFormat('d M Y')
            : 'Semua Tanggal',
    };
    $hasFilter = $search !== '' || $tindakan !== '' || $reviewStatus !== '';
@endphp

<style>
    /* OPEN-CANVAS EXECUTIVE HEADER (SELARAS SELURUH PORTAL ATASAN) */
    .so-exec-header { background: transparent; border: none; border-radius: 0; margin-bottom: 1.25rem; box-shadow: none; }
    .so-exec-header-top { display: flex; align-items: flex-end; justify-content: space-between; gap: 1rem; flex-wrap: wrap; padding: 0; }
    .so-header-left { display: flex; flex-direction: column; align-items: flex-start; gap: 0.25rem; }
    .so-kicker { display: inline-flex; align-items: center; gap: 0.45rem; font-size: 0.72rem; font-weight: 600; color: #71717a; }
    .so-kicker-dot { width: 6px; height: 6px; border-radius: 9999px; background: #18181b; }
    .so-title-row { display: flex; align-items: center; gap: 0.65rem; flex-wrap: wrap; }
    .so-title { font-size: 1.65rem; font-weight: 700; color: #18181b; margin: 0; letter-spacing: -0.03em; line-height: 1.2; }
    .so-period-pill {
        display: inline-flex; align-items: center; padding: 0.22rem 0.65rem; border-radius: 9999px;
        font-size: 0.72rem; font-weight: 600; color: #52525b; background: #ffffff; border: 1px solid #e4e4e7;
    }
    .so-exec-header .so-dp-trigger {
        height: 36px; border-radius: 10px; border: 1px solid #e4e4e7; color: #18181b;
        background: #ffffff; font-size: 0.78rem; font-weight: 600; padding: 0 0.85rem;
        box-shadow: 0 1px 2px rgba(0, 0, 0, 0.02); display: inline-flex; align-items: center; gap: 0.45rem; cursor: pointer; white-space: nowrap;
    }
    .so-exec-header .so-dp-trigger:hover { border-color: #d4d4d8; background: #fafafa; }
    .so-exec-header .so-dp-trigger.is-active { border-color: #0f172a; color: #0f172a; }

    .so-kpi-row { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 0.9rem; margin-bottom: 1.1rem; }
    @media (max-width: 1100px) { .so-kpi-row { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @media (max-width: 640px) { .so-kpi-row { grid-template-columns: 1fr; } }
    .so-kpi-row .macos-kpi-card { border-radius: 16px; border-color: #e4e4e7; }

    .so-search-wrap { position: relative; display: inline-flex; align-items: center; }
    .so-search-wrap svg { position: absolute; left: 0.65rem; color: #64748b; pointer-events: none; }
    .so-search-input {
        height: 34px; width: 245px; border: 1px solid #e4e4e7; border-radius: 8px;
        padding: 0 0.75rem 0 2rem; font-size: 0.8rem; color: #18181b; background: #ffffff;
    }
    .so-search-input:focus { border-color: #0f172a; outline: 2px solid rgba(15, 23, 42, 0.12); outline-offset: 0; }
    .so-select {
        height: 34px; border: 1px solid #e4e4e7; border-radius: 8px; padding: 0 0.7rem;
        font-size: 0.8rem; font-weight: 500; color: #18181b; background: #ffffff; cursor: pointer;
    }
    .so-select:focus { border-color: #0f172a; outline: 2px solid rgba(15, 23, 42, 0.12); }

    .so-table-clean { width: 100%; border-collapse: collapse; }
    .so-table-clean thead th {
        background: #f8fafc !important; color: #64748b !important; font-size: 0.7rem !important;
        font-weight: 700 !important; text-transform: uppercase; letter-spacing: 0.04em;
        padding: 0.7rem 0.9rem !important; border-bottom: 1px solid #e2e8f0 !important; white-space: nowrap; text-align: left !important;
    }
    .so-table-clean thead th.num-col, .so-table-clean tbody td.num-col { text-align: right !important; font-variant-numeric: tabular-nums; white-space: nowrap; }
    .so-table-clean thead th.center-col, .so-table-clean tbody td.center-col { text-align: center !important; }
    .so-table-clean tbody td { padding: 0.82rem 0.9rem !important; vertical-align: middle !important; border-bottom: 1px solid #f1f5f9 !important; font-size: 0.82rem; color: #0f172a; }
    .so-table-clean tbody tr:hover td { background: #f8fafc; }

    .so-badge { display: inline-flex; align-items: center; padding: 0.14rem 0.5rem; border-radius: 6px; font-size: 0.69rem; font-weight: 700; white-space: nowrap; }
    .so-badge.pending { background: #fffbeb; color: #b45309; border: 1px solid #fde68a; }
    .so-badge.rejected { background: #fef2f2; color: #b91c1c; border: 1px solid #fecaca; }
    .so-badge.approved { background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; }
    .so-badge.neutral { background: #f8fafc; color: #475569; border: 1px solid #cbd5e1; }

    /* Pagination Standar Portal Atasan */
    .so-pagination-bar {
        display: flex; align-items: center; justify-content: space-between; gap: 0.75rem;
        flex-wrap: wrap; padding: 0.7rem 1rem; border-top: 1px solid #e2e8f0; background: #fcfcfd;
    }
    .so-page-info { display: flex; align-items: center; gap: 0.65rem; font-size: 0.78rem; color: #64748b; }
    .so-page-info strong { color: #0f172a; font-weight: 700; }
    .so-page-size { height: 28px; border: 1px solid #e2e8f0; border-radius: 6px; padding: 0 0.45rem; font-size: 0.76rem; font-weight: 600; color: #0f172a; background: #ffffff; cursor: pointer; }
    .so-page-controls { display: inline-flex; align-items: center; gap: 0.25rem; }
    .so-pg-btn {
        min-width: 30px; height: 30px; padding: 0 0.5rem; border: 1px solid #e2e8f0; border-radius: 7px;
        background: #ffffff; color: #334155; font-size: 0.76rem; font-weight: 600; text-decoration: none;
        display: inline-flex; align-items: center; justify-content: center;
    }
    .so-pg-btn:hover { border-color: #cbd5e1; background: #f1f5f9; color: #0f172a; }
    .so-pg-btn.active { background: #0f172a; border-color: #0f172a; color: #ffffff; font-weight: 700; }
    .so-pg-btn.disabled { opacity: 0.42; pointer-events: none; }

    /* 2-Panel Date Range Picker Standar Portal Atasan */
    .so-dp-wrap { position: relative; display: inline-flex; }
    .so-dp-popover {
        display: none; position: absolute; right: 0; top: calc(100% + 6px); width: 452px; max-width: 92vw;
        background: #ffffff; border: 1px solid #d1d5db; border-radius: 10px;
        box-shadow: 0 12px 28px rgba(15, 23, 42, 0.14); z-index: 600; overflow: hidden;
    }
    .so-dp-popover.open { display: block; }
    .so-dp-body { display: flex; }
    .so-dp-sidebar {
        width: 148px; border-right: 1px solid #e5e7eb; background: #f9fafb;
        padding: 0.55rem 0.4rem; display: flex; flex-direction: column; gap: 0.12rem;
    }
    .so-dp-preset {
        width: 100%; text-align: left; border: none; background: transparent; color: #374151;
        font-size: 0.76rem; font-weight: 500; padding: 0.44rem 0.6rem; border-radius: 5px; cursor: pointer;
    }
    .so-dp-preset:hover { background: #e5e7eb; color: #111827; }
    .so-dp-preset.active { background: #111827; color: #ffffff; font-weight: 600; }
    .so-dp-calendar { flex: 1; padding: 0.75rem 0.85rem; }
    .so-dp-cal-head { display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.55rem; }
    .so-dp-cal-title { border: none; background: transparent; font-size: 0.82rem; font-weight: 700; color: #111827; padding: 0.22rem 0.5rem; }
    .so-dp-nav-btn {
        width: 26px; height: 26px; display: inline-flex; align-items: center; justify-content: center;
        border: 1px solid #e2e8f0; border-radius: 6px; background: #ffffff; color: #334155; cursor: pointer;
    }
    .so-dp-weekdays { display: grid; grid-template-columns: repeat(7, 1fr); margin-bottom: 0.25rem; }
    .so-dp-weekdays span { text-align: center; font-size: 0.68rem; font-weight: 700; color: #94a3b8; padding: 0.2rem 0; }
    .so-dp-days { display: grid; grid-template-columns: repeat(7, 1fr); row-gap: 2px; }
    .so-dp-day {
        height: 30px; display: flex; align-items: center; justify-content: center; font-size: 0.78rem;
        font-weight: 500; color: #1e293b; border: none; background: transparent; cursor: pointer; border-radius: 6px;
    }
    .so-dp-day:hover { background: #f1f5f9; }
    .so-dp-day.is-out { color: #cbd5e1; cursor: default; }
    .so-dp-day.is-today { font-weight: 800; box-shadow: inset 0 0 0 1px #94a3b8; }
    .so-dp-day.is-in-range { background: #f1f5f9; border-radius: 0; }
    .so-dp-day.is-start, .so-dp-day.is-end { background: #0f172a !important; color: #ffffff !important; font-weight: 700; }
    .so-dp-footer {
        display: flex; align-items: center; justify-content: space-between; padding: 0.55rem 0.85rem;
        border-top: 1px solid #e5e7eb; background: #f9fafb; font-size: 0.75rem; color: #64748b;
    }
</style>

<div class="macos-dashboard-container">
    {{-- 1. OPEN-CANVAS EXECUTIVE HEADER + 2-PANEL DATE PICKER (IDENTIK VERIFIKASI PO & SELISIH SERAH TERIMA) --}}
    <div class="so-exec-header">
        <div class="so-exec-header-top">
            <div class="so-header-left">
                <div class="so-kicker">
                    <span class="so-kicker-dot"></span>
                    <span>Monitoring &amp; Audit &bull; Retur &amp; Pemusnahan Penjualan</span>
                </div>
                <div class="so-title-row">
                    <h1 class="so-title">Retur &amp; Pemusnahan</h1>
                    <span class="so-period-pill">{{ $periodText }}</span>
                </div>
            </div>

            <form id="returDateForm" method="GET" action="{{ route($baseRoute) }}" style="margin: 0;">
                @if ($search !== '')<input type="hidden" name="search" value="{{ $search }}">@endif
                @if ($tindakan !== '')<input type="hidden" name="tindakan" value="{{ $tindakan }}">@endif
                @if ($reviewStatus !== '')<input type="hidden" name="review_status" value="{{ $reviewStatus }}">@endif
                <input type="hidden" name="per_page" value="{{ $perPage }}">
                <input type="hidden" name="preset" id="returPresetInput" value="{{ $preset }}">
                <input type="hidden" name="date_from" id="returStartInput" value="{{ $dateFrom }}">
                <input type="hidden" name="date_to" id="returEndInput" value="{{ $dateTo }}">

                <div class="so-dp-wrap" id="returDpWrap">
                    <button type="button" id="returDpTrigger" class="so-dp-trigger {{ $preset !== 'ALL' ? 'is-active' : '' }}" onclick="toggleReturDp(event)">
                        <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
                            <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                            <line x1="16" y1="2" x2="16" y2="6"></line>
                            <line x1="8" y1="2" x2="8" y2="6"></line>
                            <line x1="3" y1="10" x2="21" y2="10"></line>
                        </svg>
                        <span>{{ $periodText }}</span>
                    </button>

                    <div id="returDpPopover" class="so-dp-popover" onclick="event.stopPropagation()">
                        <div class="so-dp-body">
                            <div class="so-dp-sidebar">
                                <button type="button" class="so-dp-preset {{ $preset === 'ALL' ? 'active' : '' }}" onclick="applyReturPreset('ALL')">Semua Tanggal</button>
                                <button type="button" class="so-dp-preset {{ $preset === 'TODAY' ? 'active' : '' }}" onclick="applyReturPreset('TODAY')">Hari Ini</button>
                                <button type="button" class="so-dp-preset {{ $preset === '7D' ? 'active' : '' }}" onclick="applyReturPreset('7D')">7 Hari Terakhir</button>
                                <button type="button" class="so-dp-preset {{ $preset === '30D' ? 'active' : '' }}" onclick="applyReturPreset('30D')">30 Hari Terakhir</button>
                                <button type="button" class="so-dp-preset {{ $preset === 'MONTH' ? 'active' : '' }}" onclick="applyReturPreset('MONTH')">Bulan Ini</button>
                                <button type="button" class="so-dp-preset {{ $preset === 'LAST_MONTH' ? 'active' : '' }}" onclick="applyReturPreset('LAST_MONTH')">Bulan Lalu</button>
                            </div>
                            <div class="so-dp-calendar">
                                <div class="so-dp-cal-head">
                                    <button type="button" class="so-dp-nav-btn" onclick="shiftReturCalNav(-1)" aria-label="Bulan sebelumnya">&lsaquo;</button>
                                    <button type="button" id="returCalTitle" class="so-dp-cal-title" style="cursor: pointer;" onclick="cycleReturCalView()">-</button>
                                    <button type="button" class="so-dp-nav-btn" onclick="shiftReturCalNav(1)" aria-label="Bulan berikutnya">&rsaquo;</button>
                                </div>
                                <div id="returCalWeekdays" class="so-dp-weekdays">
                                    <span>Min</span><span>Sen</span><span>Sel</span><span>Rab</span><span>Kam</span><span>Jum</span><span>Sab</span>
                                </div>
                                <div id="returCalDays" class="so-dp-days"></div>
                            </div>
                        </div>
                        <div class="so-dp-footer">
                            <span id="returDpSummary">{{ $periodText }}</span>
                            <div style="display: flex; align-items: center; gap: 0.45rem;">
                                <button type="button" onclick="applyReturPreset('ALL')" style="background: none; border: none; color: #64748b; font-size: 0.76rem; font-weight: 600; cursor: pointer;">Reset</button>
                                <button type="button" onclick="commitReturDate()" style="padding: 0.36rem 0.85rem; border-radius: 6px; border: 1px solid #0f172a; background: #0f172a; color: #ffffff; font-size: 0.76rem; font-weight: 700; cursor: pointer;">Terapkan</button>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>

    {{-- 2. 4 KARTU KPI STANDAR PORTAL ATASAN (.macos-kpi-card) --}}
    <div class="so-kpi-row">
        <div class="macos-kpi-card">
            <div class="kpi-top-row">
                <span class="kpi-label">Total Retur</span>
                <span class="kpi-chip neutral">{{ number_format($returSummary['total_docs'] ?? 0, 0, ',', '.') }} Dok</span>
            </div>
            <div class="kpi-value-big">Rp {{ number_format($returSummary['total_nilai'] ?? 0, 0, ',', '.') }}</div>
            <div class="kpi-sub-text">
                <span>{{ number_format($returSummary['total_qty'] ?? 0, 2, ',', '.') }} unit barang diretur</span>
            </div>
        </div>

        <div class="macos-kpi-card">
            <div class="kpi-top-row">
                <span class="kpi-label">Kerugian Pemusnahan</span>
                <span class="kpi-chip {{ ($returSummary['total_qty_musnah'] ?? 0) > 0 ? 'red' : 'neutral' }}">
                    {{ number_format($returSummary['total_qty_musnah'] ?? 0, 2, ',', '.') }} Unit
                </span>
            </div>
            <div class="kpi-value-big" style="color: {{ ($returSummary['nilai_musnah'] ?? 0) > 0 ? '#dc2626' : '#18181b' }};">
                Rp {{ number_format($returSummary['nilai_musnah'] ?? 0, 0, ',', '.') }}
            </div>
            <div class="kpi-sub-text">
                <span>{{ number_format($returSummary['total_qty_masuk'] ?? 0, 2, ',', '.') }} unit masuk karantina / sortir ulang</span>
            </div>
        </div>

        <div class="macos-kpi-card">
            <div class="kpi-top-row">
                <span class="kpi-label">Potong Tagihan &amp; Refund</span>
                <span class="kpi-chip {{ ($returSummary['refund_pending_count'] ?? 0) > 0 ? 'red' : 'green' }}">
                    {{ $returSummary['refund_pending_count'] ?? 0 }} Pending
                </span>
            </div>
            <div class="kpi-value-big">Rp {{ number_format(($returSummary['total_potong_tagihan'] ?? 0) + ($returSummary['total_refund'] ?? 0), 0, ',', '.') }}</div>
            <div class="kpi-sub-text">
                <span>Kirim Ganti (Replace): Rp {{ number_format($returSummary['total_replace'] ?? 0, 0, ',', '.') }}</span>
            </div>
        </div>

        <div class="macos-kpi-card">
            <div class="kpi-top-row">
                <span class="kpi-label">Status Tinjauan Atasan</span>
                <span id="kpiReturStatusChip" class="kpi-chip {{ ($returSummary['unreviewed_count'] ?? 0) > 0 ? 'red' : 'green' }}">
                    {{ ($returSummary['unreviewed_count'] ?? 0) > 0 ? 'Perlu Audit' : 'Lengkap' }}
                </span>
            </div>
            <div id="kpiReturUnreviewedText" class="kpi-value-big" style="color: {{ ($returSummary['unreviewed_count'] ?? 0) > 0 ? '#b45309' : '#15803d' }};">
                {{ ($returSummary['unreviewed_count'] ?? 0) > 0 ? ($returSummary['unreviewed_count'] . ' Dokumen') : 'Selesai' }}
            </div>
            <div class="kpi-sub-text">
                <span>Semua periode belum ditinjau: <strong id="kpiAllUnreviewedCount">{{ $returSummary['all_unreviewed_count'] ?? 0 }}</strong></span>
            </div>
        </div>
    </div>

    {{-- 3. TABEL MONITORING RETUR & PEMUSNAHAN STANDAR PORTAL ATASAN --}}
    <div class="macos-content-section">
        <div class="your-file-toolbar" style="margin-bottom: 0.85rem;">
            <div>
                <div style="font-size: 0.95rem; font-weight: 700; color: #0f172a;">Daftar Retur &amp; Pemusnahan Penjualan</div>
            </div>

            <form method="GET" action="{{ route($baseRoute) }}" class="file-toolbar-right-actions" style="margin: 0;">
                <input type="hidden" name="preset" value="{{ $preset }}">
                @if ($dateFrom)<input type="hidden" name="date_from" value="{{ $dateFrom }}">@endif
                @if ($dateTo)<input type="hidden" name="date_to" value="{{ $dateTo }}">@endif
                <input type="hidden" name="per_page" value="{{ $perPage }}">

                <div class="so-search-wrap">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    <input type="text" name="search" value="{{ $search }}" class="so-search-input" placeholder="Cari no. retur, SO, pelanggan, alasan...">
                </div>

                <select name="tindakan" class="so-select" onchange="this.form.submit()" aria-label="Filter tindakan retur">
                    <option value="">Semua Tindakan</option>
                    <option value="DIMUSNAHKAN" {{ ($tindakan ?? '') === 'DIMUSNAHKAN' ? 'selected' : '' }}>Ada Pemusnahan</option>
                    <option value="MASUK_STOK" {{ ($tindakan ?? '') === 'MASUK_STOK' ? 'selected' : '' }}>Masuk Stok / Karantina</option>
                    <option value="POTONG_TAGIHAN" {{ ($tindakan ?? '') === 'POTONG_TAGIHAN' ? 'selected' : '' }}>Potong Tagihan</option>
                    <option value="TUKAR_GULING" {{ ($tindakan ?? '') === 'TUKAR_GULING' ? 'selected' : '' }}>Kirim Ulang (Replace)</option>
                    <option value="REFUND_TUNAI" {{ ($tindakan ?? '') === 'REFUND_TUNAI' ? 'selected' : '' }}>Refund Tunai</option>
                </select>

                <select name="review_status" class="so-select" onchange="this.form.submit()" aria-label="Filter status tinjauan">
                    <option value="">Semua Tinjauan</option>
                    <option value="UNREVIEWED" {{ ($reviewStatus ?? '') === 'UNREVIEWED' ? 'selected' : '' }}>Perlu Ditinjau</option>
                    <option value="REVIEWED" {{ ($reviewStatus ?? '') === 'REVIEWED' ? 'selected' : '' }}>Sudah Ditinjau</option>
                </select>

                @if ($hasFilter)
                    <a href="{{ route($baseRoute, ['preset' => $preset]) }}" class="so-select" style="display: inline-flex; align-items: center; text-decoration: none;">Reset</a>
                @endif
            </form>
        </div>

        <div class="file-table-container">
            <table class="macos-file-table so-table-clean">
                <thead>
                    <tr>
                        <th style="width: 24%;">Dokumen &amp; Produk</th>
                        <th style="width: 24%;">Pelanggan &amp; Alasan</th>
                        <th style="width: 17%;">Disposisi Fisik</th>
                        <th style="width: 17%;" class="num-col">Tindakan &amp; Nilai</th>
                        <th style="width: 11%;" class="center-col">Status</th>
                        <th style="width: 7%;" class="center-col">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($returList as $ret)
                        @php
                            $qtyMasuk = (float) ($ret->total_qty_masuk_persediaan ?? 0);
                            $qtyMusnah = (float) ($ret->total_qty_dimusnahkan ?? 0);
                            $firstItem = $ret->details->first();
                            $prodDesc = $firstItem?->barang?->barang_nm ?? 'Produk Retur';
                            if ($ret->details->count() > 1) {
                                $prodDesc .= ' (+' . ($ret->details->count() - 1) . ' item)';
                            }
                            $customerNm = $ret->customer?->customer_nm ?? 'Pelanggan Umum';
                            $formattedDate = $ret->retur_tgl ? \Carbon\Carbon::parse($ret->retur_tgl)->translatedFormat('d M Y') : '-';
                            $needsReview = !$ret->atasan_reviewed_st;
                            $menuId = 'returActionMenu_' . $ret->retur_id;
                        @endphp
                        <tr class="file-row {{ $needsReview ? 'pending-highlight' : '' }}" id="returRow_{{ $ret->retur_id }}">
                            {{-- Dokumen & Produk --}}
                            <td>
                                <div class="file-name-cell">
                                    <div class="doc-icon-wrap {{ $qtyMusnah > 0 ? 'red' : ($needsReview ? 'blue' : 'gray') }}" id="returDocIcon_{{ $ret->retur_id }}">
                                        <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6"/></svg>
                                    </div>
                                    <div style="min-width: 0;">
                                        <a href="{{ route('gudang.po.approval_center.retur_penjualan_show', $ret->retur_id) }}" class="file-title-link">
                                            {{ $ret->retur_no }}
                                        </a>
                                        <div class="commodity-sub-label" title="{{ $prodDesc }}">
                                            {{ \Illuminate\Support\Str::limit($prodDesc, 34) }}
                                        </div>
                                    </div>
                                </div>
                            </td>

                            {{-- Pelanggan & Alasan --}}
                            <td>
                                <div class="supplier-cell-wrap">
                                    <span class="supplier-name-text" title="{{ $customerNm }}">{{ \Illuminate\Support\Str::limit($customerNm, 28) }}</span>
                                    <span class="supplier-date-sub">
                                        {{ $formattedDate }}@if($ret->order) &bull; {{ $ret->order->so_no }}@endif
                                    </span>
                                    @if (!empty($ret->alasan_txt))
                                        <span class="commodity-sub-label" title="{{ $ret->alasan_txt }}">{{ \Illuminate\Support\Str::limit($ret->alasan_txt, 42) }}</span>
                                    @endif
                                </div>
                            </td>

                            {{-- Disposisi Fisik --}}
                            <td>
                                <div style="display: flex; gap: 4px; flex-wrap: wrap;">
                                    @if ($qtyMasuk > 0)
                                        <span class="so-badge approved">Masuk Stok: {{ number_format($qtyMasuk, 2, ',', '.') }}</span>
                                    @endif
                                    @if ($qtyMusnah > 0)
                                        <span class="so-badge rejected">Musnah: {{ number_format($qtyMusnah, 2, ',', '.') }}</span>
                                    @endif
                                    @if ($qtyMasuk <= 0 && $qtyMusnah <= 0)
                                        <span class="so-badge neutral">-</span>
                                    @endif
                                </div>
                            </td>

                            {{-- Tindakan & Nilai --}}
                            <td class="num-col">
                                <span class="file-nominal-bold">Rp {{ number_format((float) $ret->total_nilai, 0, ',', '.') }}</span>
                                <div class="commodity-sub-label">
                                    {{ $ret->tindakan_label }}
                                    @if ($ret->tindakan_cd === 'REFUND_TUNAI')
                                        &bull; {{ strtoupper((string) $ret->refund_status) === 'SETTLED' ? 'Cair' : 'Belum Cair' }}
                                    @elseif ($ret->tindakan_cd === 'TUKAR_GULING')
                                        &bull; {{ strtoupper((string) $ret->replace_status) === 'COMPLETED' ? 'Terkirim' : 'Menunggu Ganti' }}
                                    @endif
                                </div>
                            </td>

                            {{-- Status Tinjauan Atasan --}}
                            <td class="center-col" id="returReviewStatusCell_{{ $ret->retur_id }}">
                                @if ($ret->atasan_reviewed_st)
                                    <span class="status-chip-clean chip-approved">Ditinjau</span>
                                    <div style="font-size: 0.68rem; color: #64748b; margin-top: 2px;">{{ \Illuminate\Support\Str::limit($ret->atasan_reviewed_by ?? 'Pimpinan', 16) }}</div>
                                @else
                                    <span class="status-chip-clean chip-pending">Perlu Tinjau</span>
                                @endif
                            </td>

                            {{-- Aksi (Menu Titik 3 Standar Portal Atasan) --}}
                            <td class="center-col" style="position: relative;">
                                <div style="display: inline-flex; align-items: center; justify-content: center;">
                                    <button type="button"
                                            class="btn-row-action-dots"
                                            onclick="toggleSmartActionDropdown(this, event, '{{ $menuId }}')"
                                            title="Menu Tindakan">
                                        <svg width="16" height="16" fill="currentColor" viewBox="0 0 24 24" style="pointer-events: none;"><circle cx="12" cy="5" r="2"/><circle cx="12" cy="12" r="2"/><circle cx="12" cy="19" r="2"/></svg>
                                    </button>
                                </div>

                                <div id="{{ $menuId }}" class="action-dropdown-menu macos-action-popup">
                                    @if ($needsReview)
                                        <button type="button"
                                                class="action-dropdown-item pending-action-item"
                                                id="btnMenuReview_{{ $ret->retur_id }}"
                                                onclick="openModalReviewRetur({{ $ret->retur_id }}, @js($ret->retur_no), @js($customerNm), @js(number_format((float) $ret->total_nilai, 0, ',', '.')), {{ $qtyMusnah > 0 ? 'true' : 'false' }})">
                                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                            <span>Tandai Sudah Ditinjau</span>
                                        </button>
                                    @endif
                                    <a href="{{ route('gudang.po.approval_center.retur_penjualan_show', $ret->retur_id) }}" class="action-dropdown-item">
                                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                        <span>Lihat Detail Retur</span>
                                    </a>
                                    <a href="{{ route('penjualan.retur.export-pdf', $ret->retur_id) }}" target="_blank" rel="noopener" class="action-dropdown-item">
                                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                                        <span>Berita Acara Retur PDF</span>
                                    </a>
                                    @if ($qtyMusnah > 0)
                                        <a href="{{ route('penjualan.retur.export-pemusnahan-pdf', $ret->retur_id) }}" target="_blank" rel="noopener" class="action-dropdown-item">
                                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                            <span>BA Pemusnahan PDF</span>
                                        </a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" style="text-align: center; padding: 2rem 1rem; color: #64748b;">
                                Belum ada dokumen retur penjualan untuk filter yang dipilih.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

            @if($returList->total() > 0)
                <div class="so-pagination-bar">
                    <div class="so-page-info">
                        <span>Menampilkan <strong>{{ $returList->firstItem() }}&ndash;{{ $returList->lastItem() }}</strong> dari <strong>{{ $returList->total() }}</strong> dokumen</span>
                        <form method="GET" action="{{ route($baseRoute) }}" style="display: inline-flex; align-items: center; gap: 0.35rem; margin: 0;">
                            <input type="hidden" name="preset" value="{{ $preset }}">
                            @if($dateFrom)<input type="hidden" name="date_from" value="{{ $dateFrom }}">@endif
                            @if($dateTo)<input type="hidden" name="date_to" value="{{ $dateTo }}">@endif
                            @if(!empty($search))<input type="hidden" name="search" value="{{ $search }}">@endif
                            @if(!empty($tindakan))<input type="hidden" name="tindakan" value="{{ $tindakan }}">@endif
                            @if(!empty($reviewStatus))<input type="hidden" name="review_status" value="{{ $reviewStatus }}">@endif
                            <span>Baris:</span>
                            <select name="per_page" class="so-page-size" onchange="this.form.submit()">
                                @foreach([10, 15, 25, 50] as $pp)
                                    <option value="{{ $pp }}" {{ (int) $perPage === $pp ? 'selected' : '' }}>{{ $pp }}</option>
                                @endforeach
                            </select>
                        </form>
                    </div>

                    <div class="so-page-controls">
                        <a href="{{ $returList->previousPageUrl() ?: '#' }}" class="so-pg-btn {{ $returList->onFirstPage() ? 'disabled' : '' }}">&lsaquo;</a>
                        @for($p = 1; $p <= $returList->lastPage(); $p++)
                            <a href="{{ $returList->url($p) }}" class="so-pg-btn {{ $p === $returList->currentPage() ? 'active' : '' }}">{{ $p }}</a>
                        @endfor
                        <a href="{{ $returList->nextPageUrl() ?: '#' }}" class="so-pg-btn {{ !$returList->hasMorePages() ? 'disabled' : '' }}">&rsaquo;</a>
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>

{{-- Modal Konfirmasi Tinjauan Retur oleh Pimpinan --}}
<div id="modalReviewRetur" style="display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.55); z-index: 9999; align-items: center; justify-content: center; padding: 1rem;">
    <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; width: 100%; max-width: 440px; padding: 1.25rem; box-shadow: 0 20px 40px rgba(0,0,0,0.2);">
        <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 0.75rem; margin-bottom: 0.75rem;">
            <div>
                <h3 style="margin: 0; font-size: 1rem; font-weight: 800; color: #0f172a;">Tandai Retur Telah Ditinjau</h3>
                <p id="reviewReturMeta" style="margin: 0.25rem 0 0; font-size: 0.78rem; color: #64748b;">-</p>
            </div>
            <button type="button" onclick="closeModalReviewRetur()" style="background: none; border: none; color: #64748b; font-size: 1.25rem; cursor: pointer; line-height: 1;">&times;</button>
        </div>

        <div id="reviewReturMusnahAlert" style="display: none; background: #fef2f2; border: 1px solid #fecaca; color: #b91c1c; border-radius: 8px; padding: 0.55rem 0.75rem; font-size: 0.75rem; font-weight: 600; margin-bottom: 0.75rem;">
            Dokumen ini memuat barang yang dimusnahkan. Pastikan Berita Acara Pemusnahan sudah diperiksa.
        </div>

        <div style="margin-bottom: 1rem;">
            <label for="reviewReturCatatan" style="display: block; font-size: 0.78rem; font-weight: 700; color: #0f172a; margin-bottom: 0.3rem;">Catatan Pimpinan <span style="font-weight: 500; color: #64748b;">(Opsional)</span></label>
            <textarea id="reviewReturCatatan" rows="3" maxlength="500"
                      style="width: 100%; box-sizing: border-box; border: 1px solid #cbd5e1; border-radius: 8px; padding: 0.55rem 0.75rem; font-size: 0.8rem; color: #0f172a;"
                      placeholder="Contoh: Sudah sesuai laporan QC / setuju pemusnahan."></textarea>
        </div>

        <div style="display: flex; justify-content: flex-end; gap: 0.5rem;">
            <button type="button" onclick="closeModalReviewRetur()" class="so-select" style="padding: 0 0.9rem;">Batal</button>
            <button type="button" id="btnConfirmReviewRetur" onclick="submitReviewRetur()"
                    style="height: 34px; padding: 0 1rem; border-radius: 8px; border: 1px solid #0f172a; background: #0f172a; color: #ffffff; font-size: 0.78rem; font-weight: 700; cursor: pointer;">
                Konfirmasi Ditinjau
            </button>
        </div>
    </div>
</div>

<script>
(function () {
    const MONTH_FULL_ID = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
    const MONTH_SHORT_ID = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
    let calYear = new Date().getFullYear();
    let calMonth = new Date().getMonth();
    let calView = 'DAYS';
    let draftFrom = @json($dateFrom);
    let draftTo = @json($dateTo);
    let draftPreset = @json($preset);

    function fmtIso(d) {
        return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
    }
    function fmtPretty(iso) {
        if (!iso || iso.length < 10) return '';
        const [y, m, d] = iso.split('-');
        return `${d} ${MONTH_SHORT_ID[parseInt(m, 10) - 1] || m} ${y}`;
    }
    function updateSummary() {
        const el = document.getElementById('returDpSummary');
        if (!el) return;
        if (!draftFrom && !draftTo) el.textContent = 'Semua tanggal';
        else if (draftFrom && (!draftTo || draftFrom === draftTo)) el.textContent = fmtPretty(draftFrom);
        else el.textContent = `${fmtPretty(draftFrom)} - ${fmtPretty(draftTo)}`;
    }
    function renderCal() {
        const titleEl = document.getElementById('returCalTitle');
        const wkEl = document.getElementById('returCalWeekdays');
        const daysEl = document.getElementById('returCalDays');
        if (!titleEl || !daysEl) return;
        if (calView === 'MONTHS') {
            titleEl.textContent = String(calYear);
            if (wkEl) wkEl.style.display = 'none';
            daysEl.style.gridTemplateColumns = 'repeat(3, 1fr)';
            daysEl.innerHTML = MONTH_SHORT_ID.map((m, idx) =>
                `<button type="button" class="so-dp-day ${idx === calMonth ? 'is-start' : ''}" style="height: 38px;" onclick="selectReturCalMonth(${idx})">${m}</button>`
            ).join('');
        } else if (calView === 'YEARS') {
            const startY = Math.floor(calYear / 12) * 12;
            titleEl.textContent = `${startY} - ${startY + 11}`;
            if (wkEl) wkEl.style.display = 'none';
            daysEl.style.gridTemplateColumns = 'repeat(3, 1fr)';
            let yHtml = '';
            for (let y = startY; y < startY + 12; y++) {
                yHtml += `<button type="button" class="so-dp-day ${y === calYear ? 'is-start' : ''}" style="height: 38px;" onclick="selectReturCalYear(${y})">${y}</button>`;
            }
            daysEl.innerHTML = yHtml;
        } else {
            titleEl.textContent = `${MONTH_FULL_ID[calMonth]} ${calYear}`;
            if (wkEl) wkEl.style.display = 'grid';
            daysEl.style.gridTemplateColumns = 'repeat(7, 1fr)';
            const firstDay = new Date(calYear, calMonth, 1).getDay();
            const daysInMonth = new Date(calYear, calMonth + 1, 0).getDate();
            const prevDays = new Date(calYear, calMonth, 0).getDate();
            const todayIso = fmtIso(new Date());
            let html = '';
            for (let i = firstDay - 1; i >= 0; i--) {
                html += `<button type="button" class="so-dp-day is-out" disabled>${prevDays - i}</button>`;
            }
            for (let d = 1; d <= daysInMonth; d++) {
                const iso = `${calYear}-${String(calMonth + 1).padStart(2, '0')}-${String(d).padStart(2, '0')}`;
                let cls = 'so-dp-day';
                if (iso === todayIso) cls += ' is-today';
                if (draftFrom && iso === draftFrom) cls += ' is-start';
                if (draftTo && iso === draftTo) cls += ' is-end';
                if (draftFrom && draftTo && iso > draftFrom && iso < draftTo) cls += ' is-in-range';
                html += `<button type="button" class="${cls}" onclick="pickReturDay('${iso}')">${d}</button>`;
            }
            daysEl.innerHTML = html;
        }
        updateSummary();
    }

    window.toggleReturDp = function (e) {
        if (e) e.stopPropagation();
        const pop = document.getElementById('returDpPopover');
        if (!pop) return;
        const willOpen = !pop.classList.contains('open');
        pop.classList.toggle('open', willOpen);
        if (willOpen) {
            calView = 'DAYS';
            if (draftFrom && draftFrom.length >= 7) {
                calYear = parseInt(draftFrom.slice(0, 4), 10);
                calMonth = parseInt(draftFrom.slice(5, 7), 10) - 1;
            }
            renderCal();
        }
    };
    window.cycleReturCalView = function () {
        calView = calView === 'DAYS' ? 'MONTHS' : (calView === 'MONTHS' ? 'YEARS' : 'DAYS');
        renderCal();
    };
    window.selectReturCalMonth = function (m) { calMonth = m; calView = 'DAYS'; renderCal(); };
    window.selectReturCalYear = function (y) { calYear = y; calView = 'MONTHS'; renderCal(); };
    window.shiftReturCalNav = function (delta) {
        if (calView === 'MONTHS') calYear += delta;
        else if (calView === 'YEARS') calYear += delta * 12;
        else {
            calMonth += delta;
            if (calMonth < 0) { calMonth = 11; calYear--; }
            if (calMonth > 11) { calMonth = 0; calYear++; }
        }
        renderCal();
    };
    window.pickReturDay = function (iso) {
        draftPreset = 'CUSTOM';
        if (!draftFrom || (draftFrom && draftTo)) { draftFrom = iso; draftTo = ''; }
        else if (iso < draftFrom) { draftTo = draftFrom; draftFrom = iso; }
        else { draftTo = iso; }
        document.querySelectorAll('#returDpPopover .so-dp-preset').forEach(b => b.classList.remove('active'));
        renderCal();
    };
    window.applyReturPreset = function (presetVal) {
        const today = new Date();
        let f = '', t = '';
        if (presetVal === 'TODAY') { f = t = fmtIso(today); }
        else if (presetVal === '7D') { const s = new Date(today); s.setDate(s.getDate() - 7); f = fmtIso(s); t = fmtIso(today); }
        else if (presetVal === '30D') { const s = new Date(today); s.setDate(s.getDate() - 30); f = fmtIso(s); t = fmtIso(today); }
        else if (presetVal === 'MONTH') { f = fmtIso(new Date(today.getFullYear(), today.getMonth(), 1)); t = fmtIso(today); }
        else if (presetVal === 'LAST_MONTH') { f = fmtIso(new Date(today.getFullYear(), today.getMonth() - 1, 1)); t = fmtIso(new Date(today.getFullYear(), today.getMonth(), 0)); }

        document.getElementById('returPresetInput').value = presetVal;
        document.getElementById('returStartInput').value = f;
        document.getElementById('returEndInput').value = t;
        document.getElementById('returDateForm').submit();
    };
    window.commitReturDate = function () {
        const finalFrom = draftFrom;
        const finalTo = draftTo || draftFrom;
        document.getElementById('returPresetInput').value = (!finalFrom && !finalTo) ? 'ALL' : (draftPreset || 'CUSTOM');
        document.getElementById('returStartInput').value = finalFrom;
        document.getElementById('returEndInput').value = finalTo;
        document.getElementById('returDateForm').submit();
    };
    document.addEventListener('click', function (e) {
        const wrap = document.getElementById('returDpWrap');
        if (wrap && !wrap.contains(e.target)) {
            document.getElementById('returDpPopover')?.classList.remove('open');
        }
    });

    let activeReviewReturId = null;
    window.openModalReviewRetur = function (returId, returNo, customerNm, totalNilai, hasMusnah) {
        activeReviewReturId = returId;
        document.querySelectorAll('.action-dropdown-menu.show').forEach(m => m.classList.remove('show'));
        const meta = document.getElementById('reviewReturMeta');
        if (meta) meta.textContent = `${returNo} • ${customerNm} • Rp ${totalNilai}`;
        const alertBox = document.getElementById('reviewReturMusnahAlert');
        if (alertBox) alertBox.style.display = hasMusnah ? 'block' : 'none';
        const noteEl = document.getElementById('reviewReturCatatan');
        if (noteEl) noteEl.value = '';
        const modal = document.getElementById('modalReviewRetur');
        if (modal) modal.style.display = 'flex';
    };
    window.closeModalReviewRetur = function () {
        const modal = document.getElementById('modalReviewRetur');
        if (modal) modal.style.display = 'none';
        activeReviewReturId = null;
    };
    window.submitReviewRetur = async function () {
        if (!activeReviewReturId) return;
        const btn = document.getElementById('btnConfirmReviewRetur');
        const noteEl = document.getElementById('reviewReturCatatan');
        const catatan = noteEl ? noteEl.value.trim() : '';
        if (btn) {
            btn.disabled = true;
            btn.textContent = 'Menyimpan...';
        }
        try {
            const urlTpl = @json(route('gudang.po.approval_center.retur_penjualan_review', ['id' => 999999]));
            const res = await fetch(urlTpl.replace('999999', String(activeReviewReturId)), {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
                },
                body: JSON.stringify({ atasan_catatan: catatan })
            });
            const data = await res.json();
            if (!res.ok || data.status !== 'success') {
                throw new Error(data.message || 'Gagal menyimpan tinjauan.');
            }
            const statusCell = document.getElementById(`returReviewStatusCell_${activeReviewReturId}`);
            if (statusCell) {
                const esc = (s) => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
                statusCell.innerHTML = `<span class="status-chip-clean chip-approved">Ditinjau</span><div style="font-size: 0.68rem; color: #64748b; margin-top: 2px;">${esc(data.reviewed_by)}</div>`;
            }
            const row = document.getElementById(`returRow_${activeReviewReturId}`);
            if (row) row.classList.remove('pending-highlight');
            const menuBtn = document.getElementById(`btnMenuReview_${activeReviewReturId}`);
            if (menuBtn) menuBtn.remove();

            ['sidebarReturBadge', 'kpiAllUnreviewedCount'].forEach(elId => {
                const badge = document.getElementById(elId);
                if (badge) {
                    const nextVal = Math.max(0, (parseInt(badge.textContent || '0', 10) || 0) - 1);
                    badge.textContent = String(nextVal);
                    if (elId === 'sidebarReturBadge' && nextVal <= 0) badge.style.display = 'none';
                }
            });
            const kpiTxt = document.getElementById('kpiReturUnreviewedText');
            if (kpiTxt) {
                const cur = parseInt(kpiTxt.textContent || '0', 10) || 0;
                const next = Math.max(0, cur - 1);
                if (next <= 0) {
                    kpiTxt.textContent = 'Selesai';
                    kpiTxt.style.color = '#15803d';
                    const chip = document.getElementById('kpiReturStatusChip');
                    if (chip) {
                        chip.textContent = 'Lengkap';
                        chip.className = 'kpi-chip green';
                    }
                } else {
                    kpiTxt.textContent = `${next} Dokumen`;
                }
            }
            closeModalReviewRetur();
        } catch (err) {
            alert(err.message || 'Gagal menyimpan tinjauan retur.');
        } finally {
            if (btn) {
                btn.disabled = false;
                btn.textContent = 'Konfirmasi Ditinjau';
            }
        }
    };
})();
</script>
@endsection

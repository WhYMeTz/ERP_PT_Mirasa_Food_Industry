@extends('layouts.executive')

@section('title', 'Verifikasi PO Penjualan - Portal Atasan')

@section('content')
<style>
    /* OPEN-CANVAS EXECUTIVE HEADER (SELARAS SELURUH PORTAL ATASAN) */
    .so-exec-header {
        background: transparent;
        border: none;
        border-radius: 0;
        margin-bottom: 1.25rem;
        box-shadow: none;
    }
    .so-exec-header-top {
        display: flex;
        align-items: flex-end;
        justify-content: space-between;
        gap: 1rem;
        flex-wrap: wrap;
        padding: 0;
    }
    .so-header-left {
        display: flex;
        flex-direction: column;
        align-items: flex-start;
        gap: 0.25rem;
    }
    .so-kicker {
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
        font-size: 0.72rem;
        font-weight: 600;
        color: #71717a;
    }
    .so-kicker-dot {
        width: 6px;
        height: 6px;
        border-radius: 9999px;
        background: #18181b;
    }
    .so-subtitle { font-size: 0.8125rem; color: #64748b; }
    .so-toolbar-wrap { margin-left: auto; display: flex; align-items: center; flex-wrap: wrap; gap: 0.6rem; }
    .so-title-row {
        display: flex;
        align-items: center;
        gap: 0.65rem;
        flex-wrap: wrap;
    }
    .so-title {
        font-size: 1.65rem;
        font-weight: 700;
        color: #18181b;
        margin: 0;
        letter-spacing: -0.03em;
        line-height: 1.2;
    }
    .so-period-pill {
        display: inline-flex;
        align-items: center;
        padding: 0.22rem 0.65rem;
        border-radius: 9999px;
        font-size: 0.72rem;
        font-weight: 600;
        color: #52525b;
        background: #ffffff;
        border: 1px solid #e4e4e7;
    }
    .so-exec-header .so-dp-trigger,
    .so-toolbar-wrap .so-dp-trigger {
        height: 36px;
        border-radius: 10px;
        border-color: #e4e4e7;
        color: #18181b;
        font-weight: 600;
        padding: 0 0.85rem;
        box-shadow: 0 1px 2px rgba(0, 0, 0, 0.02);
    }
    .so-kpi-row .macos-kpi-card {
        border-radius: 16px;
        border-color: #e4e4e7;
    }
    .so-kpi-row {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 0.9rem;
        margin-bottom: 1.1rem;
    }
    @media (max-width: 1100px) {
        .so-kpi-row { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    @media (max-width: 640px) {
        .so-kpi-row { grid-template-columns: 1fr; }
    }
    .so-search-wrap {
        position: relative;
        display: inline-flex;
        align-items: center;
    }
    .so-search-wrap svg {
        position: absolute;
        left: 0.65rem;
        color: #64748b;
        pointer-events: none;
    }
    .so-search-input {
        height: 34px;
        width: 245px;
        border: 1px solid #e4e4e7;
        border-radius: 8px;
        padding: 0 0.75rem 0 2rem;
        font-size: 0.8rem;
        color: #18181b;
        background: #ffffff;
    }
    .so-search-input:focus {
        border-color: #0f172a;
        outline: 2px solid rgba(15, 23, 42, 0.12);
        outline-offset: 0;
    }
    .so-select {
        height: 34px;
        border: 1px solid #e4e4e7;
        border-radius: 8px;
        padding: 0 0.7rem;
        font-size: 0.8rem;
        font-weight: 500;
        color: #18181b;
        background: #ffffff;
        cursor: pointer;
    }
    .so-select:focus {
        border-color: #0f172a;
        outline: 2px solid rgba(15, 23, 42, 0.12);
    }
    .so-table-clean {
        width: 100%;
        border-collapse: collapse;
    }
    .so-table-clean thead th {
        background: #f8fafc !important;
        color: #64748b !important;
        font-size: 0.7rem !important;
        font-weight: 700 !important;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        padding: 0.7rem 0.9rem !important;
        border-bottom: 1px solid #e2e8f0 !important;
        white-space: nowrap;
        text-align: left !important;
    }
    .so-table-clean thead th.num-col,
    .so-table-clean tbody td.num-col {
        text-align: right !important;
        font-variant-numeric: tabular-nums;
        white-space: nowrap;
    }
    .so-table-clean thead th.center-col,
    .so-table-clean tbody td.center-col {
        text-align: center !important;
    }
    .so-table-clean tbody td {
        padding: 0.82rem 0.9rem !important;
        vertical-align: middle !important;
        border-bottom: 1px solid #f1f5f9 !important;
        font-size: 0.82rem;
        color: #0f172a;
    }
    .so-table-clean tbody tr:hover td {
        background: #f8fafc;
    }
    .so-doc-link {
        font-weight: 700;
        color: #0284c7;
        text-decoration: none;
    }
    .so-doc-link:hover { text-decoration: underline; }
    .so-badge {
        display: inline-flex;
        align-items: center;
        padding: 0.18rem 0.54rem;
        border-radius: 6px;
        font-size: 0.7rem;
        font-weight: 700;
        white-space: nowrap;
    }
    .so-badge.pending { background: #fffbeb; color: #b45309; border: 1px solid #fde68a; }
    .so-badge.revision { background: #fff7ed; color: #c2410c; border: 1px solid #fed7aa; }
    .so-badge.rejected { background: #fef2f2; color: #b91c1c; border: 1px solid #fecaca; }
    .so-badge.approved { background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; }
    .so-badge.info { background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; }
    .so-badge.neutral { background: #f8fafc; color: #475569; border: 1px solid #cbd5e1; }

    .so-btn-action {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 0.36rem 0.82rem;
        border-radius: 8px;
        border: 1px solid #0f172a;
        background: #0f172a;
        color: #ffffff;
        font-size: 0.75rem;
        font-weight: 700;
        text-decoration: none;
        white-space: nowrap;
        cursor: pointer;
    }
    .so-btn-action:hover { background: #1e293b; color: #ffffff; }
    .so-btn-action.secondary {
        background: #ffffff;
        color: #0f172a;
        border-color: #cbd5e1;
    }
    .so-btn-action.secondary:hover { background: #f8fafc; border-color: #94a3b8; }

    /* Pagination */
    .so-pagination-bar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        flex-wrap: wrap;
        padding: 0.7rem 1rem;
        border-top: 1px solid #e2e8f0;
        background: #fcfcfd;
    }
    .so-page-info {
        display: flex;
        align-items: center;
        gap: 0.65rem;
        font-size: 0.78rem;
        color: #64748b;
    }
    .so-page-info strong { color: #0f172a; font-weight: 700; }
    .so-page-size {
        height: 28px;
        border: 1px solid #e2e8f0;
        border-radius: 6px;
        padding: 0 0.45rem;
        font-size: 0.76rem;
        font-weight: 600;
        color: #0f172a;
        background: #ffffff;
        cursor: pointer;
    }
    .so-page-controls { display: inline-flex; align-items: center; gap: 0.25rem; }
    .so-pg-btn {
        min-width: 30px; height: 30px; padding: 0 0.5rem;
        border: 1px solid #e2e8f0; border-radius: 7px;
        background: #ffffff; color: #334155; font-size: 0.76rem; font-weight: 600;
        text-decoration: none; display: inline-flex; align-items: center; justify-content: center;
    }
    .so-pg-btn:hover { border-color: #cbd5e1; background: #f1f5f9; color: #0f172a; }
    .so-pg-btn.active { background: #0f172a; border-color: #0f172a; color: #ffffff; font-weight: 700; }
    .so-pg-btn.disabled { opacity: 0.42; pointer-events: none; }

    /* Date Range Picker */
    .so-dp-wrap { position: relative; display: inline-flex; }
    .so-dp-trigger {
        height: 30px;
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
        padding: 0 0.72rem;
        border: 1px solid #d1d5db;
        border-radius: 6px;
        background: #ffffff;
        color: #18181b;
        font-size: 0.78rem;
        font-weight: 500;
        cursor: pointer;
        white-space: nowrap;
    }
    .so-dp-trigger:hover { border-color: #9ca3af; background: #f8fafc; }
    .so-dp-trigger.is-active { border-color: #0f172a; color: #0f172a; font-weight: 600; }
    .so-dp-popover {
        display: none;
        position: absolute;
        right: 0;
        top: calc(100% + 6px);
        width: 452px;
        background: #ffffff;
        border: 1px solid #d1d5db;
        border-radius: 8px;
        box-shadow: 0 12px 28px rgba(15, 23, 42, 0.14);
        z-index: 600;
        overflow: hidden;
    }
    .so-dp-popover.open { display: block; }
    .so-dp-body { display: flex; }
    .so-dp-sidebar {
        width: 148px;
        border-right: 1px solid #e5e7eb;
        background: #f9fafb;
        padding: 0.55rem 0.4rem;
        display: flex;
        flex-direction: column;
        gap: 0.12rem;
    }
    .so-dp-preset {
        width: 100%; text-align: left; border: none; background: transparent;
        color: #374151; font-size: 0.76rem; font-weight: 500;
        padding: 0.44rem 0.6rem; border-radius: 5px; cursor: pointer;
    }
    .so-dp-preset:hover { background: #e5e7eb; color: #111827; }
    .so-dp-preset.active { background: #111827; color: #ffffff; font-weight: 600; }
    .so-dp-calendar { flex: 1; padding: 0.75rem 0.85rem; }
    .so-dp-cal-head { display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.55rem; }
    .so-dp-cal-title {
        border: none; background: transparent; font-size: 0.82rem; font-weight: 700;
        color: #111827; cursor: pointer; padding: 0.22rem 0.5rem; border-radius: 5px;
    }
    .so-dp-cal-title:hover { background: #f3f4f6; }
    .so-dp-nav-btn {
        width: 26px; height: 26px; border: 1px solid #e5e7eb; border-radius: 5px;
        background: #ffffff; color: #374151; font-size: 0.9rem; cursor: pointer;
        display: inline-flex; align-items: center; justify-content: center;
    }
    .so-dp-nav-btn:hover { background: #f3f4f6; color: #111827; }
    .so-dp-weekdays {
        display: grid; grid-template-columns: repeat(7, 1fr);
        text-align: center; font-size: 0.68rem; font-weight: 600; color: #6b7280; margin-bottom: 0.3rem;
    }
    .so-dp-days { display: grid; grid-template-columns: repeat(7, 1fr); gap: 2px; }
    .so-dp-day {
        height: 29px; border: none; background: transparent; border-radius: 5px;
        font-size: 0.76rem; font-weight: 500; color: #1f2937; cursor: pointer;
    }
    .so-dp-day:hover { background: #f3f4f6; }
    .so-dp-day.is-out { color: #9ca3af; }
    .so-dp-day.is-today { border: 1px solid #9ca3af; font-weight: 700; }
    .so-dp-day.is-in-range { background: #e5e7eb; color: #111827; border-radius: 0; }
    .so-dp-day.is-start, .so-dp-day.is-end { background: #111827; color: #ffffff; font-weight: 700; border-radius: 5px; }
    .so-dp-footer {
        display: flex; align-items: center; justify-content: space-between;
        padding: 0.58rem 0.85rem; border-top: 1px solid #e5e7eb; background: #f9fafb;
    }
    .so-dp-summary { font-size: 0.74rem; color: #4b5563; font-weight: 500; }
    @media (max-width: 600px) {
        .so-dp-popover { width: 310px; }
        .so-dp-body { flex-direction: column; }
        .so-dp-sidebar { width: 100%; border-right: none; border-bottom: 1px solid #e5e7eb; flex-direction: row; flex-wrap: wrap; }
        .so-dp-preset { width: auto; }
        .so-search-input { width: 100%; }
    }
</style>

@php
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
@endphp

<div class="macos-dashboard-container">

    @if(session('success'))
        <div style="background: #ecfdf5; border: 1px solid #a7f3d0; color: #065f46; padding: 0.75rem 1rem; border-radius: 9px; margin-bottom: 1rem; font-size: 0.84rem; font-weight: 600;">
            {{ session('success') }}
        </div>
    @endif
    @if(session('error'))
        <div style="background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; padding: 0.75rem 1rem; border-radius: 9px; margin-bottom: 1rem; font-size: 0.84rem; font-weight: 600;">
            {{ session('error') }}
        </div>
    @endif

    {{-- 1. OPEN-CANVAS EXECUTIVE HEADER (SELARAS SELURUH PORTAL ATASAN) --}}
    <div class="so-exec-header">
        <div class="so-exec-header-top">
            <div class="so-header-left">
                <h1 class="so-title">Verifikasi PO Penjualan</h1>
                <div class="so-subtitle">Antrean &amp; verifikasi pesanan pelanggan sebelum pengiriman</div>
            </div>
        </div>
    </div>

    {{-- 2. 4 KARTU KPI STANDAR PORTAL ATASAN --}}
    <div class="so-kpi-row">
        <div class="macos-kpi-card">
            <div class="kpi-top-row">
                <span class="kpi-label">Menunggu Verifikasi</span>
                @if($kpi['pending_count'] > 0)
                    <span class="kpi-chip amber">Perlu Aksi</span>
                @else
                    <span class="kpi-chip green">Bersih</span>
                @endif
            </div>
            <div class="kpi-value-big" style="color: {{ $kpi['pending_count'] > 0 ? '#b45309' : '#0f172a' }};">
                {{ number_format($kpi['pending_count'], 0, ',', '.') }} <span style="font-size: 0.95rem; font-weight: 600; color: #71717a;">PO</span>
            </div>
            <div class="kpi-sub-text">
                <span>Nilai tertahan: Rp {{ number_format($kpi['pending_nilai'], 0, ',', '.') }}</span>
            </div>
        </div>

        <div class="macos-kpi-card">
            <div class="kpi-top-row">
                <span class="kpi-label">Disetujui (Siap Kirim)</span>
                <span class="kpi-chip green">Aktif</span>
            </div>
            <div class="kpi-value-big" style="color: #0f172a;">
                {{ number_format($kpi['approved_count'], 0, ',', '.') }} <span style="font-size: 0.95rem; font-weight: 600; color: #71717a;">PO</span>
            </div>
            <div class="kpi-sub-text">
                <span>Nilai aktif: Rp {{ number_format($kpi['approved_nilai'], 0, ',', '.') }}</span>
            </div>
        </div>

        <div class="macos-kpi-card">
            <div class="kpi-top-row">
                <span class="kpi-label">Perlu Revisi / Ditolak</span>
                <span class="kpi-chip neutral">Audit</span>
            </div>
            <div class="kpi-value-big" style="color: #0f172a;">
                {{ number_format($kpi['revision_count'] + $kpi['rejected_count'], 0, ',', '.') }} <span style="font-size: 0.95rem; font-weight: 600; color: #71717a;">PO</span>
            </div>
            <div class="kpi-sub-text">
                <span>{{ $kpi['revision_count'] }} Revisi &bull; {{ $kpi['rejected_count'] }} Ditolak</span>
            </div>
        </div>

        <div class="macos-kpi-card">
            <div class="kpi-top-row">
                <span class="kpi-label">Total Nilai PO Penjualan</span>
                <span class="kpi-chip neutral">{{ $kpi['total_docs'] }} Dok</span>
            </div>
            <div class="kpi-value-big" style="color: #0f172a;">
                Rp {{ number_format($kpi['total_omzet'], 0, ',', '.') }}
            </div>
            <div class="kpi-sub-text">
                <span>Periode {{ $periodText }} (di luar ditolak/batal)</span>
            </div>
        </div>
    </div>

    {{-- 3. TABEL ANTREAN VERIFIKASI PO PENJUALAN --}}
    <div class="macos-content-section">
        <div class="your-file-toolbar" style="margin-bottom: 0.85rem;">
            <div>
                <div style="font-size: 0.95rem; font-weight: 700; color: #0f172a;">Daftar PO Penjualan</div>
            </div>

            <div class="so-toolbar-wrap">
            <form id="soDateForm" method="GET" action="{{ route('gudang.po.approval_center.so') }}" style="margin: 0;">
                <input type="hidden" name="status" value="{{ $status }}">
                <input type="hidden" name="q" value="{{ $search }}">
                <input type="hidden" name="per_page" value="{{ $perPage }}">
                <input type="hidden" name="preset" id="soPresetInput" value="{{ $preset }}">
                <input type="hidden" name="date_from" id="soDateFromInput" value="{{ $dateFrom }}">
                <input type="hidden" name="date_to" id="soDateToInput" value="{{ $dateTo }}">

                <div class="so-dp-wrap" id="soDpWrap">
                    <button type="button" id="soDpTrigger" class="so-dp-trigger {{ $preset !== 'ALL' ? 'is-active' : '' }}" onclick="toggleSoDp(event)">
                        <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
                            <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                            <line x1="16" y1="2" x2="16" y2="6"></line>
                            <line x1="8" y1="2" x2="8" y2="6"></line>
                            <line x1="3" y1="10" x2="21" y2="10"></line>
                        </svg>
                        <span>{{ $periodText }}</span>
                    </button>

                    <div id="soDpPopover" class="so-dp-popover" onclick="event.stopPropagation()">
                        <div class="so-dp-body">
                            <div class="so-dp-sidebar">
                                <button type="button" class="so-dp-preset {{ $preset === 'ALL' ? 'active' : '' }}" onclick="applySoPreset('ALL')">Semua Tanggal</button>
                                <button type="button" class="so-dp-preset {{ $preset === 'TODAY' ? 'active' : '' }}" onclick="applySoPreset('TODAY')">Hari Ini</button>
                                <button type="button" class="so-dp-preset {{ $preset === '7D' ? 'active' : '' }}" onclick="applySoPreset('7D')">7 Hari Terakhir</button>
                                <button type="button" class="so-dp-preset {{ $preset === '30D' ? 'active' : '' }}" onclick="applySoPreset('30D')">30 Hari Terakhir</button>
                                <button type="button" class="so-dp-preset {{ $preset === 'MONTH' ? 'active' : '' }}" onclick="applySoPreset('MONTH')">Bulan Ini</button>
                                <button type="button" class="so-dp-preset {{ $preset === 'LAST_MONTH' ? 'active' : '' }}" onclick="applySoPreset('LAST_MONTH')">Bulan Lalu</button>
                            </div>
                            <div class="so-dp-calendar">
                                <div class="so-dp-cal-head">
                                    <button type="button" class="so-dp-nav-btn" onclick="shiftSoCalNav(-1)" aria-label="Bulan sebelumnya">&lsaquo;</button>
                                    <button type="button" id="soCalTitle" class="so-dp-cal-title">-</button>
                                    <button type="button" class="so-dp-nav-btn" onclick="shiftSoCalNav(1)" aria-label="Bulan berikutnya">&rsaquo;</button>
                                </div>
                                <div class="so-dp-weekdays">
                                    <span>Min</span><span>Sen</span><span>Sel</span><span>Rab</span><span>Kam</span><span>Jum</span><span>Sab</span>
                                </div>
                                <div id="soCalDays" class="so-dp-days"></div>
                            </div>
                        </div>
                        <div class="so-dp-footer">
                            <span id="soDpSummary" class="so-dp-summary">{{ $periodText }}</span>
                            <div style="display: flex; align-items: center; gap: 0.45rem;">
                                <button type="button" onclick="applySoPreset('ALL')" style="background: none; border: none; color: #64748b; font-size: 0.76rem; font-weight: 600; cursor: pointer; padding: 0.25rem 0.4rem;">Reset</button>
                                <button type="button" onclick="commitSoDate()" style="padding: 0.36rem 0.85rem; border-radius: 6px; border: 1px solid #0f172a; background: #0f172a; color: #ffffff; font-size: 0.76rem; font-weight: 700; cursor: pointer;">Terapkan</button>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
            <form method="GET" action="{{ route('gudang.po.approval_center.so') }}" class="file-toolbar-right-actions" style="margin: 0;">
                <input type="hidden" name="preset" value="{{ $preset }}">
                <input type="hidden" name="date_from" value="{{ $dateFrom }}">
                <input type="hidden" name="date_to" value="{{ $dateTo }}">
                <input type="hidden" name="per_page" value="{{ $perPage }}">

                <div class="so-search-wrap">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    <input type="text" name="q" value="{{ $search }}" class="so-search-input" placeholder="Cari no. PO, PO customer, pelanggan...">
                </div>

                <select name="status" class="so-select" onchange="this.form.submit()" aria-label="Filter status verifikasi">
                    <option value="ALL" {{ $status === 'ALL' ? 'selected' : '' }}>Semua Status</option>
                    <option value="PENDING_APPROVAL" {{ $status === 'PENDING_APPROVAL' ? 'selected' : '' }}>Menunggu Verifikasi</option>
                    <option value="REVISION" {{ $status === 'REVISION' ? 'selected' : '' }}>Perlu Revisi</option>
                    <option value="APPROVED" {{ $status === 'APPROVED' ? 'selected' : '' }}>Disetujui Atasan</option>
                    <option value="REJECTED" {{ $status === 'REJECTED' ? 'selected' : '' }}>Ditolak Atasan</option>
                    <option value="PROCESSING" {{ $status === 'PROCESSING' ? 'selected' : '' }}>Dalam Proses</option>
                    <option value="PARTIAL" {{ $status === 'PARTIAL' ? 'selected' : '' }}>Terkirim Sebagian</option>
                    <option value="COMPLETED" {{ $status === 'COMPLETED' ? 'selected' : '' }}>Selesai Terkirim</option>
                    <option value="CANCELLED" {{ $status === 'CANCELLED' ? 'selected' : '' }}>Dibatalkan</option>
                </select>
            </form>
            </div>
        </div>

        <div class="file-table-container">
            <table class="macos-file-table">
                <thead>
                    <tr>
                        <th style="width: 44px; text-align: center;">
                            <input type="checkbox" class="macos-checkbox-head" id="soSelectAll" onclick="soToggleAll(this)">
                        </th>
                        <th style="width: 28%;">Nomor PO &amp; Produk</th>
                        <th style="width: 22%;">Pelanggan &amp; Tgl</th>
                        <th style="width: 16%;">Diajukan Oleh</th>
                        <th style="width: 14%;">Total Tagihan</th>
                        <th style="width: 9%; text-align: center;">Status</th>
                        <th style="width: 8%; text-align: right;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($orders as $so)
                        @php
                            $st = $so->status_cd;
                            $firstDetail = $so->details->first();
                            $productDesc = $firstDetail ? ($firstDetail->barang?->barang_nm ?? 'Produk Jadi (FG)') : 'Pesanan Penjualan';
                            if ($so->details->count() > 1) {
                                $productDesc .= ' (+' . ($so->details->count() - 1) . ' item lain)';
                            }
                            $creatorName = $so->created_by ?: 'Admin Penjualan';
                            $formattedDate = $so->so_tgl ? $so->so_tgl->translatedFormat('d M Y') : '-';
                            $customerNm = $so->customer?->customer_nm ?? 'Pelanggan Umum';
                            $needsReview = in_array($st, ['PENDING_APPROVAL', 'REVISION'], true);
                        @endphp
                        <tr class="file-row {{ $st === 'PENDING_APPROVAL' ? 'pending-highlight' : '' }}" data-status="{{ $st }}" data-so-no="{{ $so->so_no }}">
                            {{-- Checkbox --}}
                            <td style="text-align: center;">
                                <input type="checkbox" class="macos-checkbox so-chk" value="{{ $so->so_id }}" onchange="soUpdateSelection()">
                            </td>

                            {{-- Nomor SO & Produk --}}
                            <td>
                                <div class="file-name-cell">
                                    <div class="doc-icon-wrap {{ $st === 'PENDING_APPROVAL' ? 'red' : ($st === 'REVISION' ? 'blue' : 'gray') }}">
                                        <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                    </div>
                                    <div style="min-width: 0;">
                                        <a href="{{ route('gudang.po.approval_center.so_show', $so->so_id) }}" class="file-title-link">
                                            {{ $so->so_no }}
                                        </a>
                                        <div class="commodity-sub-label" title="{{ $productDesc }}">
                                            {{ \Illuminate\Support\Str::limit($productDesc, 38) }}
                                        </div>
                                    </div>
                                </div>
                            </td>

                            {{-- Pelanggan & Tanggal --}}
                            <td>
                                <div class="supplier-cell-wrap">
                                    <span class="supplier-name-text" title="{{ $customerNm }}">{{ \Illuminate\Support\Str::limit($customerNm, 26) }}</span>
                                    <span class="supplier-date-sub">{{ $formattedDate }}</span>
                                </div>
                            </td>

                            {{-- Diajukan Oleh --}}
                            <td>
                                <div class="shared-by-cell">
                                    <div class="shared-avatar">
                                        {{ strtoupper(substr($creatorName, 0, 1)) }}
                                    </div>
                                    <span class="shared-name">{{ \Illuminate\Support\Str::limit($creatorName, 22) }}</span>
                                </div>
                            </td>

                            {{-- Total Tagihan --}}
                            <td>
                                <span class="file-nominal-bold">Rp {{ number_format((float) $so->total_tagihan, 0, ',', '.') }}</span>
                                <div style="font-size: 0.7rem; color: #94a3b8;">{{ $so->details->count() }} item barang</div>
                            </td>

                            {{-- Status --}}
                            <td style="text-align: center;">
                                @if($st === 'PENDING_APPROVAL')
                                    <span class="status-chip-clean chip-pending">Pending</span>
                                @elseif($st === 'REVISION')
                                    <span class="status-chip-clean chip-revision">Revisi</span>
                                @elseif(in_array($st, ['APPROVED', 'PROCESSING', 'PARTIAL', 'COMPLETED'], true))
                                    <span class="status-chip-clean chip-approved">Disetujui</span>
                                @elseif($st === 'REJECTED')
                                    <span class="status-chip-clean chip-rejected">Ditolak</span>
                                @else
                                    <span class="status-chip-clean chip-default">{{ $st }}</span>
                                @endif
                            </td>

                            {{-- Aksi (Menu Titik 3 — Identik dengan PO Pembelian) --}}
                            @php $soMenuId = 'soActionMenu_' . $so->so_id; @endphp
                            <td style="text-align: right; position: relative;">
                                <div style="display: inline-flex; align-items: center; justify-content: flex-end;">
                                    <button type="button"
                                            class="btn-row-action-dots"
                                            onclick="toggleSmartActionDropdown(this, event, '{{ $soMenuId }}')"
                                            title="Menu Tindakan">
                                        <svg width="16" height="16" fill="currentColor" viewBox="0 0 24 24" style="pointer-events: none;"><circle cx="12" cy="5" r="2"/><circle cx="12" cy="12" r="2"/><circle cx="12" cy="19" r="2"/></svg>
                                    </button>
                                </div>

                                {{-- Dropdown Floating Menu --}}
                                <div id="{{ $soMenuId }}" class="action-dropdown-menu macos-action-popup">
                                    <a href="{{ route('gudang.po.approval_center.so_show', $so->so_id) }}" class="action-dropdown-item {{ $needsReview ? 'pending-action-item' : '' }}">
                                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
                                        <span>{{ $needsReview ? 'Tinjau & Setujui' : 'Lihat Detail PO' }}</span>
                                    </a>
                                    <a href="{{ route('gudang.po.approval_center.so_export_pdf', $so->so_id) }}" target="_blank" class="action-dropdown-item">
                                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                                        <span>Download PDF</span>
                                    </a>
                                    @if($st === 'PENDING_APPROVAL')
                                        <div style="height: 1px; background: #f4f4f5; margin: 4px 0;"></div>
                                        <button type="button" class="action-dropdown-item danger-item" onclick="soCancelOne('{{ $so->so_id }}', '{{ $so->so_no }}')">
                                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                            <span>Batalkan PO</span>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" style="text-align: center; padding: 2rem 1rem; color: #64748b;">
                                Belum ada dokumen PO Penjualan untuk filter yang dipilih.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

            @if($orders->total() > 0)
                <div class="so-pagination-bar">
                    <div class="so-page-info">
                        <span>Menampilkan <strong>{{ $orders->firstItem() }}&ndash;{{ $orders->lastItem() }}</strong> dari <strong>{{ $orders->total() }}</strong> dokumen</span>
                        <form method="GET" action="{{ route('gudang.po.approval_center.so') }}" style="display: inline-flex; align-items: center; gap: 0.35rem; margin: 0;">
                            <input type="hidden" name="preset" value="{{ $preset }}">
                            <input type="hidden" name="date_from" value="{{ $dateFrom }}">
                            <input type="hidden" name="date_to" value="{{ $dateTo }}">
                            <input type="hidden" name="status" value="{{ $status }}">
                            @if($search !== '')
                                <input type="hidden" name="q" value="{{ $search }}">
                            @endif
                            <span>Baris:</span>
                            <select name="per_page" class="so-page-size" onchange="this.form.submit()">
                                @foreach([10, 25, 50] as $pp)
                                    <option value="{{ $pp }}" {{ $perPage === $pp ? 'selected' : '' }}>{{ $pp }}</option>
                                @endforeach
                            </select>
                        </form>
                    </div>

                    <div class="so-page-controls">
                        <a href="{{ $orders->previousPageUrl() ?: '#' }}" class="so-pg-btn {{ $orders->onFirstPage() ? 'disabled' : '' }}">&lsaquo;</a>
                        @for($p = 1; $p <= $orders->lastPage(); $p++)
                            <a href="{{ $orders->url($p) }}" class="so-pg-btn {{ $p === $orders->currentPage() ? 'active' : '' }}">{{ $p }}</a>
                        @endfor
                        <a href="{{ $orders->nextPageUrl() ?: '#' }}" class="so-pg-btn {{ !$orders->hasMorePages() ? 'disabled' : '' }}">&rsaquo;</a>
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>


<style>
    .ac-bulk { position:fixed; left:50%; bottom:1.5rem; transform:translate(-50%, 140%); display:flex; align-items:center; gap:.5rem; background:#18181b; color:#fff; border-radius:14px; padding:.55rem .65rem .55rem 1rem; box-shadow:0 12px 32px rgba(0,0,0,.28); z-index:900; transition:transform .2s ease; }
    button.action-dropdown-item { width:100%; background:none; border:none; text-align:left; font-family:inherit; cursor:pointer; }
    button.action-dropdown-item.danger-item { color:#dc2626; }
    .ac-bulk.show { transform:translate(-50%, 0); }
    .ac-bulk-count { font-size:.8125rem; font-weight:700; margin-right:.35rem; white-space:nowrap; }
    .ac-bulk button { border:1px solid rgba(255,255,255,.18); background:transparent; color:#fff; border-radius:9px; padding:.45rem .85rem; font-size:.8125rem; font-weight:700; cursor:pointer; font-family:inherit; }
    .ac-bulk button:hover:not(:disabled) { background:rgba(255,255,255,.12); }
    .ac-bulk button:disabled { opacity:.4; cursor:not-allowed; }
    .ac-bulk .ac-bulk-ok { background:#fff; color:#18181b; border-color:#fff; }
    .ac-bulk .ac-bulk-ok:hover:not(:disabled) { background:#e4e4e7; }
    .ac-bulk .ac-bulk-del { color:#fca5a5; }
    .ac-bulk .ac-bulk-x { border:none; padding:.45rem .6rem; font-size:1rem; line-height:1; }
</style>

{{-- Bilah aksi untuk baris yang diceklis --}}
<div class="ac-bulk" id="soBulkBar" role="toolbar" aria-label="Aksi untuk PO terpilih">
    <span class="ac-bulk-count" id="soBulkCount">0 dipilih</span>
    <button type="button" class="ac-bulk-ok" id="soBulkApprove" onclick="soBulkApprove()">Setujui Semua</button>
    <button type="button" class="ac-bulk-del" id="soBulkCancel" onclick="soBulkCancel()">Batalkan PO</button>
    <button type="button" class="ac-bulk-x" onclick="soClearSelection()" title="Batalkan pilihan" aria-label="Batalkan pilihan">&times;</button>
</div>

<script data-spa-run>
    var SO_APPROVE_URL = @json(route('gudang.po.approval_center.so_approve', ['id' => '__ID__']));
    var SO_REJECT_URL  = @json(route('gudang.po.approval_center.so_reject', ['id' => '__ID__']));
    var SO_CSRF        = @json(csrf_token());

    function soSelected() {
        return Array.from(document.querySelectorAll('.so-chk:checked')).map(function (cb) {
            var row = cb.closest('tr');
            return { id: cb.value, status: row.dataset.status, no: row.dataset.soNo };
        });
    }
    function soPending(list) {
        return list.filter(function (x) { return x.status === 'PENDING_APPROVAL'; });
    }

    function soToggleAll(master) {
        document.querySelectorAll('.so-chk').forEach(function (cb) { cb.checked = master.checked; });
        soUpdateSelection();
    }

    function soUpdateSelection() {
        var all = document.querySelectorAll('.so-chk');
        all.forEach(function (cb) { cb.closest('tr').classList.toggle('selected', cb.checked); });
        var sel = soSelected();
        var pending = soPending(sel);
        var bar = document.getElementById('soBulkBar');
        if (!bar) return;
        bar.classList.toggle('show', sel.length > 0);
        document.getElementById('soBulkCount').textContent = sel.length + ' dipilih';

        var ok = document.getElementById('soBulkApprove');
        ok.textContent = 'Setujui Semua (' + pending.length + ')';
        ok.disabled = pending.length === 0;
        ok.title = pending.length === 0 ? 'Tidak ada PO berstatus menunggu verifikasi di pilihan ini' : '';

        var cancel = document.getElementById('soBulkCancel');
        cancel.textContent = 'Batalkan PO (' + pending.length + ')';
        cancel.disabled = pending.length === 0;
        cancel.title = pending.length === 0 ? 'Hanya PO berstatus menunggu verifikasi yang bisa dibatalkan' : '';

        var master = document.getElementById('soSelectAll');
        if (master) master.checked = all.length > 0 && Array.from(all).every(function (cb) { return cb.checked; });
    }

    function soClearSelection() {
        document.querySelectorAll('.so-chk').forEach(function (cb) { cb.checked = false; });
        soUpdateSelection();
    }

    async function soProses(list, url, extra, tombolId, teksProses) {
        var btn = tombolId ? document.getElementById(tombolId) : null;
        if (btn) btn.disabled = true;
        var gagal = [];
        for (var i = 0; i < list.length; i++) {
            if (btn) btn.textContent = teksProses + ' ' + (i + 1) + '/' + list.length + '...';
            try {
                var body = new URLSearchParams(Object.assign({ _token: SO_CSRF }, extra));
                var res = await fetch(url.replace('__ID__', list[i].id), {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': SO_CSRF, 'Accept': 'text/html' },
                    body: body,
                    credentials: 'same-origin'
                });
                if (!res.ok) gagal.push(list[i].no);
            } catch (e) {
                gagal.push(list[i].no);
            }
        }
        if (gagal.length) {
            alert((list.length - gagal.length) + ' PO berhasil diproses.\nGagal: ' + gagal.join(', '));
        }
        window.location.reload();
    }

    function soBulkApprove() {
        var list = soPending(soSelected());
        if (!list.length) return;
        var nomor = list.map(function (x) { return '• ' + x.no; }).join('\n');
        if (!confirm('Setujui ' + list.length + ' PO Penjualan berikut?\n\n' + nomor)) return;
        soProses(list, SO_APPROVE_URL, {}, 'soBulkApprove', 'Memproses');
    }

    function soBulkCancel() { soCancelList(soPending(soSelected()), 'soBulkCancel'); }

    // Batalkan satu PO dari menu ⋮ pada barisnya
    function soCancelOne(id, no) {
        var menu = document.querySelector('.action-dropdown-menu.show, .action-dropdown-menu.open, .action-dropdown-menu[style*="block"]');
        if (menu) menu.style.display = 'none';
        soCancelList([{ id: String(id), no: no }], null);
    }

    function soCancelList(list, tombolId) {
        if (!list.length) return;
        var nomor = list.map(function (x) { return '• ' + x.no; }).join('\n');
        var alasan = prompt('Batalkan ' + list.length + ' PO Penjualan berikut?\n\n' + nomor + '\n\nTulis alasan pembatalan (wajib, berlaku untuk semua):');
        if (alasan === null) return;
        alasan = alasan.trim();
        if (!alasan) { alert('Alasan pembatalan wajib diisi.'); return; }
        soProses(list, SO_REJECT_URL, { approval_notes: alasan }, tombolId, 'Membatalkan');
    }
</script>

<script>
(function () {
    const MONTH_FULL_ID = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
    const MONTH_SHORT_ID = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
    let calYear = new Date().getFullYear();
    let calMonth = new Date().getMonth();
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
        const el = document.getElementById('soDpSummary');
        if (!el) return;
        if (!draftFrom && !draftTo) el.textContent = 'Semua tanggal';
        else if (draftFrom && (!draftTo || draftFrom === draftTo)) el.textContent = fmtPretty(draftFrom);
        else el.textContent = `${fmtPretty(draftFrom)} - ${fmtPretty(draftTo)}`;
    }
    function renderCal() {
        const titleEl = document.getElementById('soCalTitle');
        const daysEl = document.getElementById('soCalDays');
        if (!titleEl || !daysEl) return;
        titleEl.textContent = `${MONTH_FULL_ID[calMonth]} ${calYear}`;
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
            html += `<button type="button" class="${cls}" onclick="pickSoDay('${iso}')">${d}</button>`;
        }
        daysEl.innerHTML = html;
        updateSummary();
    }

    window.toggleSoDp = function (e) {
        if (e) e.stopPropagation();
        const pop = document.getElementById('soDpPopover');
        if (!pop) return;
        const willOpen = !pop.classList.contains('open');
        pop.classList.toggle('open', willOpen);
        if (willOpen) {
            if (draftFrom && draftFrom.length >= 7) {
                calYear = parseInt(draftFrom.slice(0, 4), 10);
                calMonth = parseInt(draftFrom.slice(5, 7), 10) - 1;
            }
            renderCal();
        }
    };
    window.shiftSoCalNav = function (delta) {
        calMonth += delta;
        if (calMonth < 0) { calMonth = 11; calYear--; }
        if (calMonth > 11) { calMonth = 0; calYear++; }
        renderCal();
    };
    window.pickSoDay = function (iso) {
        draftPreset = 'CUSTOM';
        if (!draftFrom || (draftFrom && draftTo)) { draftFrom = iso; draftTo = ''; }
        else if (iso < draftFrom) { draftTo = draftFrom; draftFrom = iso; }
        else { draftTo = iso; }
        document.querySelectorAll('#soDpPopover .so-dp-preset').forEach(b => b.classList.remove('active'));
        renderCal();
    };
    window.applySoPreset = function (preset) {
        const today = new Date();
        let f = '', t = '';
        if (preset === 'TODAY') { f = t = fmtIso(today); }
        else if (preset === '7D') { const s = new Date(today); s.setDate(s.getDate() - 7); f = fmtIso(s); t = fmtIso(today); }
        else if (preset === '30D') { const s = new Date(today); s.setDate(s.getDate() - 30); f = fmtIso(s); t = fmtIso(today); }
        else if (preset === 'MONTH') { f = fmtIso(new Date(today.getFullYear(), today.getMonth(), 1)); t = fmtIso(today); }
        else if (preset === 'LAST_MONTH') { f = fmtIso(new Date(today.getFullYear(), today.getMonth() - 1, 1)); t = fmtIso(new Date(today.getFullYear(), today.getMonth(), 0)); }

        document.getElementById('soPresetInput').value = preset;
        document.getElementById('soDateFromInput').value = f;
        document.getElementById('soDateToInput').value = t;
        document.getElementById('soDateForm').submit();
    };
    window.commitSoDate = function () {
        const finalFrom = draftFrom;
        const finalTo = draftTo || draftFrom;
        document.getElementById('soPresetInput').value = (!finalFrom && !finalTo) ? 'ALL' : (draftPreset || 'CUSTOM');
        document.getElementById('soDateFromInput').value = finalFrom;
        document.getElementById('soDateToInput').value = finalTo;
        document.getElementById('soDateForm').submit();
    };
    document.addEventListener('click', function (e) {
        const wrap = document.getElementById('soDpWrap');
        if (wrap && !wrap.contains(e.target)) {
            document.getElementById('soDpPopover')?.classList.remove('open');
        }
    });
})();
</script>
@endsection

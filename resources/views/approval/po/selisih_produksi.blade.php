@extends('layouts.executive')

@section('title', 'Monitoring Selisih Serah Terima - Portal Atasan')

@section('content')
<style>
    /* OPEN-CANVAS EXECUTIVE HEADER (SELARAS HASIL PRODUKSI, HPP, & PENJUALAN) */
    .sp-exec-header {
        background: transparent;
        border: none;
        border-radius: 0;
        margin-bottom: 1.15rem;
        overflow: visible;
    }
    .sp-exec-header-top {
        display: flex;
        align-items: flex-end;
        justify-content: space-between;
        gap: 1rem;
        flex-wrap: wrap;
        padding: 0;
    }
    .sp-header-left {
        display: flex;
        flex-direction: column;
        align-items: flex-start;
        gap: 0.25rem;
    }
    .sp-kicker {
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
        font-size: 0.72rem;
        font-weight: 600;
        color: #71717a;
    }
    .sp-kicker-dot {
        width: 6px;
        height: 6px;
        border-radius: 9999px;
        background: #18181b;
    }
    .sp-hero-title {
        font-size: 1.65rem;
        font-weight: 700;
        color: #18181b;
        letter-spacing: -0.03em;
        line-height: 1.2;
        margin: 0;
    }
    .sp-hero-controls {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        flex-wrap: wrap;
    }
    .sp-pabrik-switch {
        display: inline-flex;
        align-items: center;
        background: #f4f4f5;
        border: 1px solid #e4e4e7;
        border-radius: 10px;
        padding: 3px;
        gap: 2px;
        overflow: hidden;
    }
    .sp-pabrik-btn {
        height: 28px;
        padding: 0 0.85rem;
        border: none;
        border-right: none;
        border-radius: 7px;
        background: transparent;
        color: #71717a;
        font-size: 0.76rem;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.15s ease;
        white-space: nowrap;
    }
    .sp-pabrik-btn:hover { color: #18181b; background: transparent; }
    .sp-pabrik-btn.active {
        background: #ffffff;
        color: #18181b;
        font-weight: 700;
        box-shadow: 0 1px 2px rgba(0, 0, 0, 0.08);
    }
    .sp-exec-header .sp-date-trigger {
        height: 36px;
        background: #ffffff;
        border: 1px solid #e4e4e7;
        color: #18181b;
        border-radius: 10px;
        padding: 0 0.85rem;
        font-size: 0.78rem;
        font-weight: 600;
        box-shadow: 0 1px 2px rgba(0, 0, 0, 0.02);
    }
    .sp-exec-header .sp-date-trigger:hover {
        background: #fafafa;
        border-color: #d4d4d8;
    }
    .sp-exec-header .sp-date-trigger.is-active {
        background: #ffffff;
        border-color: #e4e4e7;
        color: #18181b;
    }
    .sp-exec-header-tabs {
        display: flex;
        align-items: center;
        padding: 0;
        margin-top: 0.95rem;
        border-top: none;
        background: transparent;
        border-radius: 0;
    }
    #spTypePills {
        display: inline-flex;
        align-items: center;
        gap: 3px;
        flex-wrap: wrap;
        background: #f4f4f5;
        border: 1px solid #e4e4e7;
        padding: 3px;
        border-radius: 10px;
    }
    #spTypePills .btn-tab-pill {
        padding: 0.38rem 0.85rem;
        border: none;
        border-bottom: none;
        border-radius: 7px;
        margin-bottom: 0;
        font-size: 0.79rem;
        font-weight: 600;
        color: #71717a;
        background: transparent;
        transition: all 0.15s ease;
    }
    #spTypePills .btn-tab-pill:hover {
        color: #18181b;
        background: transparent;
    }
    #spTypePills .btn-tab-pill.active {
        background: #ffffff;
        color: #18181b;
        font-weight: 700;
        box-shadow: 0 1px 2px rgba(0, 0, 0, 0.06);
    }
    .macos-kpi-card {
        border-radius: 16px;
        border-color: #e4e4e7;
    }
    .sp-kpi-row {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 0.9rem;
        margin-bottom: 1.15rem;
    }
    @media (max-width: 1100px) { .sp-kpi-row { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @media (max-width: 640px) { .sp-kpi-row { grid-template-columns: 1fr; } }
    .sp-table-search {
        position: relative;
        width: 245px;
        max-width: 100%;
    }
    .sp-table-search svg {
        position: absolute;
        left: 0.7rem;
        top: 50%;
        transform: translateY(-50%);
        pointer-events: none;
    }
    .sp-table-search input {
        width: 100%;
        box-sizing: border-box;
        height: 34px;
        padding: 0 0.75rem 0 2.1rem;
        border: 1px solid #e4e4e7;
        border-radius: 8px;
        background: #ffffff;
        color: #0f172a;
        font-size: 0.8rem;
        outline: none;
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }
    .sp-table-search input:focus {
        border-color: #0f172a;
        box-shadow: 0 0 0 3px rgba(15, 23, 42, 0.06);
    }
    .sp-btn-lacak {
        padding: 0.42rem 0.9rem;
        border-radius: 8px;
        border: 1px solid #0f172a;
        background: #0f172a;
        color: #ffffff;
        font-size: 0.775rem;
        font-weight: 700;
        cursor: pointer;
        transition: background 0.15s ease;
    }
    .sp-btn-lacak:hover { background: #1e293b; }
    .sp-table-clean thead th {
        background: #f8fafc !important;
        color: #64748b !important;
        font-size: 0.7rem !important;
        font-weight: 700 !important;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        padding: 0.7rem 0.9rem !important;
        border-bottom: 1px solid #e2e8f0 !important;
        white-space: nowrap;
    }
    .sp-table-clean tbody td {
        padding: 0.9rem 0.9rem !important;
        vertical-align: top !important;
        border-bottom: 1px solid #f1f5f9 !important;
    }
    .sp-table-clean tbody tr.sp-data-row:hover td {
        background: #f8fafc;
    }
    .sp-selisih-pill {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 0.22rem 0.6rem;
        border-radius: 9999px;
        font-size: 0.76rem;
        font-weight: 800;
        font-variant-numeric: tabular-nums;
        white-space: nowrap;
    }
    .sp-select {
        height: 34px;
        max-width: 225px;
        border: 1px solid #e4e4e7;
        border-radius: 8px;
        padding: 0 0.7rem;
        font-size: 0.8125rem;
        font-weight: 500;
        color: #18181b;
        background: #ffffff;
        cursor: pointer;
        outline: none;
        text-overflow: ellipsis;
        transition: border-color 0.2s ease;
    }
    .sp-select:focus { border-color: #18181b; }
    .sp-date-popover-wrap {
        position: relative;
        display: inline-flex;
    }
    .sp-date-trigger {
        height: 34px;
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
        padding: 0 0.72rem;
        border: 1px solid #e4e4e7;
        border-radius: 8px;
        background: #ffffff;
        color: #18181b;
        font-size: 0.8125rem;
        font-weight: 500;
        cursor: pointer;
        white-space: nowrap;
        transition: all 0.15s ease;
    }
    .sp-date-trigger:hover {
        border-color: #cbd5e1;
        background: #f8fafc;
    }
    .sp-date-trigger.is-active {
        border-color: #0f172a;
        background: #f8fafc;
        color: #0f172a;
        font-weight: 600;
    }
    .sp-date-trigger-clear {
        display: none;
        align-items: center;
        justify-content: center;
        width: 16px;
        height: 16px;
        border-radius: 9999px;
        background: #e2e8f0;
        color: #334155;
        font-size: 0.72rem;
        line-height: 1;
        margin-left: 0.1rem;
        transition: all 0.15s ease;
    }
    .sp-date-trigger.is-active .sp-date-trigger-clear { display: inline-flex; }
    .sp-date-trigger-clear:hover { background: #0f172a; color: #ffffff; }
    .sp-date-popover {
        display: none;
        position: absolute;
        right: 0;
        top: calc(100% + 6px);
        width: 452px;
        box-sizing: border-box;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        box-shadow: 0 16px 36px rgba(15, 23, 42, 0.14), 0 2px 6px rgba(15, 23, 42, 0.05);
        overflow: hidden;
        z-index: 90;
    }
    .sp-date-popover *, .sp-date-popover *::before, .sp-date-popover *::after {
        box-sizing: border-box;
    }
    .sp-date-popover.open { display: block; }
    .sp-dp-body {
        display: flex;
        min-height: 256px;
    }
    .sp-dp-sidebar {
        width: 148px;
        flex-shrink: 0;
        background: #f8fafc;
        border-right: 1px solid #e2e8f0;
        padding: 0.65rem 0.5rem;
        display: flex;
        flex-direction: column;
        gap: 2px;
    }
    .sp-dp-preset {
        width: 100%;
        text-align: left;
        padding: 0.44rem 0.65rem;
        border: none;
        border-radius: 6px;
        background: transparent;
        color: #475569;
        font-size: 0.78rem;
        font-weight: 500;
        cursor: pointer;
        transition: all 0.12s ease;
    }
    .sp-dp-preset:hover {
        background: #e2e8f0;
        color: #0f172a;
    }
    .sp-dp-preset.active {
        background: #0f172a;
        color: #ffffff;
        font-weight: 600;
    }
    .sp-dp-calendar {
        flex: 1;
        padding: 0.75rem 0.9rem;
        display: flex;
        flex-direction: column;
    }
    .sp-dp-cal-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 0.65rem;
    }
    .sp-dp-cal-title {
        font-size: 0.84rem;
        font-weight: 700;
        color: #0f172a;
        background: transparent;
        border: none;
        border-radius: 6px;
        padding: 0.22rem 0.55rem;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 0.25rem;
        transition: background 0.12s ease;
    }
    .sp-dp-cal-title:hover {
        background: #f1f5f9;
    }
    .sp-dp-grid-12 {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 0.4rem;
        padding-top: 0.35rem;
    }
    .sp-dp-cell-lg {
        height: 40px;
        border: 1px solid transparent;
        border-radius: 8px;
        background: transparent;
        color: #1e293b;
        font-size: 0.8rem;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.12s ease;
    }
    .sp-dp-cell-lg:hover {
        background: #f1f5f9;
        color: #0f172a;
    }
    .sp-dp-cell-lg.is-current {
        background: #0f172a;
        color: #ffffff;
        font-weight: 700;
    }
    .sp-dp-nav-btn {
        width: 26px;
        height: 26px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border: 1px solid #e2e8f0;
        border-radius: 6px;
        background: #ffffff;
        color: #334155;
        font-size: 0.85rem;
        cursor: pointer;
        transition: all 0.12s ease;
    }
    .sp-dp-nav-btn:hover {
        background: #f1f5f9;
        border-color: #cbd5e1;
        color: #0f172a;
    }
    .sp-dp-weekdays {
        display: grid;
        grid-template-columns: repeat(7, 1fr);
        margin-bottom: 0.25rem;
    }
    .sp-dp-weekdays span {
        text-align: center;
        font-size: 0.68rem;
        font-weight: 700;
        color: #94a3b8;
        padding: 0.2rem 0;
    }
    .sp-dp-days {
        display: grid;
        grid-template-columns: repeat(7, 1fr);
        row-gap: 2px;
    }
    .sp-dp-day {
        height: 30px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 0.78rem;
        font-weight: 500;
        color: #1e293b;
        border: none;
        background: transparent;
        cursor: pointer;
        border-radius: 6px;
        position: relative;
        transition: background 0.1s ease, color 0.1s ease;
    }
    .sp-dp-day:hover {
        background: #f1f5f9;
        color: #0f172a;
    }
    .sp-dp-day.is-outside {
        color: #cbd5e1;
    }
    .sp-dp-day.is-today {
        font-weight: 800;
        box-shadow: inset 0 0 0 1px #94a3b8;
    }
    .sp-dp-day.in-range {
        background: #f1f5f9;
        color: #0f172a;
        border-radius: 0;
    }
    .sp-dp-day.is-start,
    .sp-dp-day.is-end {
        background: #0f172a !important;
        color: #ffffff !important;
        font-weight: 700;
        box-shadow: none;
    }
    .sp-dp-day.is-start { border-radius: 6px 0 0 6px; }
    .sp-dp-day.is-end { border-radius: 0 6px 6px 0; }
    .sp-dp-day.is-start.is-end { border-radius: 6px; }
    .sp-dp-footer {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 0.6rem 0.9rem;
        border-top: 1px solid #e2e8f0;
        background: #ffffff;
        gap: 0.5rem;
    }
    .sp-dp-range-summary {
        font-size: 0.74rem;
        color: #475569;
        font-weight: 600;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .sp-search-box input {
        width: 235px;
    }
    .sp-search-box input:focus {
        width: 260px;
    }
    .sp-timeline-step {
        border: 1px solid #e4e4e7;
        border-radius: 10px;
        padding: 0.85rem 1rem;
        background: #ffffff;
    }
    .sp-step-badge {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 22px;
        height: 22px;
        border-radius: 9999px;
        background: #18181b;
        color: #ffffff;
        font-size: 0.72rem;
        font-weight: 800;
        margin-right: 0.45rem;
    }
    .sp-note-textarea {
        width: 100%;
        box-sizing: border-box;
        min-height: 64px;
        resize: vertical;
        border: 1.5px solid #94a3b8;
        border-radius: 8px;
        padding: 0.55rem 0.75rem;
        font-size: 0.82rem;
        line-height: 1.45;
        color: #0f172a;
        background: #ffffff;
        outline: none;
        font-family: inherit;
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }
    .sp-note-textarea::placeholder {
        color: #64748b;
    }
    .sp-note-textarea:focus {
        border-color: #0f172a;
        box-shadow: 0 0 0 3px rgba(15, 23, 42, 0.08);
    }
    .sp-btn-primary {
        padding: 0.52rem 1.05rem;
        border-radius: 8px;
        border: 1px solid #0f172a;
        background: #0f172a;
        color: #ffffff;
        font-size: 0.8rem;
        font-weight: 700;
        cursor: pointer;
        transition: background 0.15s ease;
    }
    .sp-btn-primary:hover { background: #1e293b; }
    .sp-btn-primary:disabled { opacity: 0.6; cursor: not-allowed; }
    .sp-btn-secondary {
        padding: 0.52rem 1.05rem;
        border-radius: 8px;
        border: 1px solid #cbd5e1;
        background: #ffffff;
        color: #334155;
        font-size: 0.8rem;
        font-weight: 600;
        cursor: pointer;
        transition: background 0.15s ease, border-color 0.15s ease;
    }
    .sp-btn-secondary:hover { background: #f8fafc; border-color: #94a3b8; }
</style>

@php
    $spTotal = $selisihProduksi['total_item'] ?? 0;
    $spRevisi = $selisihProduksi['total_revisi'] ?? 0;
    $spReviewed = $selisihProduksi['total_reviewed'] ?? 0;
    $spNet = (float) ($selisihProduksi['net_selisih_kg'] ?? 0);
    $spNetKtn = (float) ($selisihProduksi['net_selisih_ktn'] ?? 0);
@endphp
<div class="macos-dashboard-container anim-fade-up">

    {{-- OPEN-CANVAS EXECUTIVE HEADER (SELARAS HASIL PRODUKSI, HPP, & PENJUALAN) --}}
    <div class="sp-exec-header">
        <div class="sp-exec-header-top">
            <div class="sp-header-left">
                <div class="sp-kicker">
                    <span class="sp-kicker-dot"></span>
                    <span>Monitoring &amp; Audit &bull; Produksi WIP &amp; Pengemasan FG</span>
                </div>
                <h1 class="sp-hero-title">Selisih Serah Terima</h1>
            </div>

            <div class="sp-hero-controls">
                <input type="hidden" id="spPabrikFilter" value="ALL">
                <div class="sp-pabrik-switch" id="spPabrikSwitch" role="group" aria-label="Pilih Perusahaan">
                    <button type="button" class="sp-pabrik-btn active" data-pabrik="ALL" onclick="setSpPabrikFilter('ALL', this)">Semua</button>
                    @foreach ($perusahaans ?? [] as $p)
                        @php $pCode = strtoupper((string) $p->gudang_cd); @endphp
                        <button type="button" class="sp-pabrik-btn" data-pabrik="{{ $pCode }}" onclick="setSpPabrikFilter('{{ $pCode }}', this)" title="{{ $p->gudang_nm }}">{{ $pCode }}</button>
                    @endforeach
                </div>

                <div class="sp-date-popover-wrap" id="spDatePopoverWrap">
                    <input type="hidden" id="spDateFrom" value="">
                    <input type="hidden" id="spDateTo" value="">
                    <button type="button" id="spDateTrigger" class="sp-date-trigger" onclick="toggleSpDatePopover(event)">
                        <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                            <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                            <line x1="16" y1="2" x2="16" y2="6"></line>
                            <line x1="8" y1="2" x2="8" y2="6"></line>
                            <line x1="3" y1="10" x2="21" y2="10"></line>
                        </svg>
                        <span id="spDateTriggerLabel">Semua Tanggal</span>
                        <span class="sp-date-trigger-clear" onclick="clearSpDateInline(event)" title="Reset tanggal">&times;</span>
                    </button>
                    <div id="spDatePopover" class="sp-date-popover" onclick="event.stopPropagation()">
                        <div class="sp-dp-body">
                            <div class="sp-dp-sidebar">
                                <button type="button" class="sp-dp-preset active" data-preset="ALL" onclick="applySpDatePreset('ALL')">Semua Tanggal</button>
                                <button type="button" class="sp-dp-preset" data-preset="TODAY" onclick="applySpDatePreset('TODAY')">Hari Ini</button>
                                <button type="button" class="sp-dp-preset" data-preset="7D" onclick="applySpDatePreset('7D')">7 Hari Terakhir</button>
                                <button type="button" class="sp-dp-preset" data-preset="30D" onclick="applySpDatePreset('30D')">30 Hari Terakhir</button>
                                <button type="button" class="sp-dp-preset" data-preset="MONTH" onclick="applySpDatePreset('MONTH')">Bulan Ini</button>
                                <button type="button" class="sp-dp-preset" data-preset="LAST_MONTH" onclick="applySpDatePreset('LAST_MONTH')">Bulan Lalu</button>
                            </div>
                            <div class="sp-dp-calendar">
                                <div class="sp-dp-cal-head">
                                    <button type="button" class="sp-dp-nav-btn" onclick="shiftSpCalNav(-1)" title="Sebelumnya">&lsaquo;</button>
                                    <button type="button" id="spCalMonthTitle" class="sp-dp-cal-title" onclick="cycleSpCalView()" title="Klik untuk pilih bulan / tahun">-</button>
                                    <button type="button" class="sp-dp-nav-btn" onclick="shiftSpCalNav(1)" title="Berikutnya">&rsaquo;</button>
                                </div>
                                <div id="spCalWeekdays" class="sp-dp-weekdays">
                                    <span>Min</span><span>Sen</span><span>Sel</span><span>Rab</span><span>Kam</span><span>Jum</span><span>Sab</span>
                                </div>
                                <div id="spCalDays" class="sp-dp-days"></div>
                            </div>
                        </div>
                        <div class="sp-dp-footer">
                            <span id="spDpSummary" class="sp-dp-range-summary">Semua periode</span>
                            <div style="display: flex; align-items: center; gap: 0.45rem;">
                                <button type="button" onclick="applySpDatePreset('ALL')" style="background: none; border: none; color: #64748b; font-size: 0.76rem; font-weight: 600; cursor: pointer; padding: 0.25rem 0.4rem;">Reset</button>
                                <button type="button" onclick="commitSpDatePicker()" style="padding: 0.36rem 0.85rem; border-radius: 6px; border: 1px solid #0f172a; background: #0f172a; color: #ffffff; font-size: 0.76rem; font-weight: 700; cursor: pointer;">Terapkan</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="sp-exec-header-tabs">
            <div id="spTypePills">
                <button type="button" class="btn-tab-pill active" data-type="UNREVIEWED" onclick="setSpTypeFilter('UNREVIEWED', this)">Belum Ditinjau</button>
                <button type="button" class="btn-tab-pill" data-type="MINUS" onclick="setSpTypeFilter('MINUS', this)">Selisih Minus</button>
                <button type="button" class="btn-tab-pill" data-type="PLUS" onclick="setSpTypeFilter('PLUS', this)">Selisih Plus</button>
                <button type="button" class="btn-tab-pill" data-type="REVISI" onclick="setSpTypeFilter('REVISI', this)">Perlu Cek Ulang</button>
                <button type="button" class="btn-tab-pill" data-type="REVIEWED" onclick="setSpTypeFilter('REVIEWED', this)">Sudah Ditinjau</button>
            </div>
        </div>
    </div>

    <div class="sp-kpi-row">
        <div class="macos-kpi-card" id="execSelisihCard">
            <div class="kpi-top-row">
                <span class="kpi-label">Belum Ditinjau</span>
                <span class="kpi-chip {{ $spTotal > 0 ? 'red' : 'green' }}" id="execSelisihChip">
                    {{ $spTotal > 0 ? 'Perlu Pengecekan' : 'Semua Aman' }}
                </span>
            </div>
            <div class="kpi-value-big" id="execSelisihVal" style="{{ $spTotal > 0 ? 'color: #dc2626;' : 'color: #059669;' }}">
                {{ $spTotal }} <span style="font-size: 0.95rem; font-weight: 600; color: #71717a;">Item</span>
            </div>
            <div class="kpi-sub-text">
                <span>WIP &amp; FG belum dicek pimpinan</span>
            </div>
        </div>

        <div class="macos-kpi-card">
            <div class="kpi-top-row">
                <span class="kpi-label">Netto Selisih Aktif</span>
                <span class="kpi-chip neutral">WIP &amp; FG</span>
            </div>
            <div class="kpi-value-big" id="execSelisihNet" style="display: flex; align-items: baseline; gap: 0.65rem; flex-wrap: wrap; font-size: 1.45rem;">
                <span style="color: {{ $spNet < 0 ? '#dc2626' : '#0f172a' }};">
                    {{ $spNet > 0 ? '+' : '' }}{{ number_format($spNet, fmod($spNet, 1) === 0.0 ? 0 : 2, ',', '.') }}
                    <span style="font-size: 0.85rem; font-weight: 600; color: #71717a;">Kg</span>
                </span>
                <span style="font-size: 1rem; font-weight: 400; color: #cbd5e1;">|</span>
                <span style="color: {{ $spNetKtn < 0 ? '#dc2626' : '#0f172a' }};">
                    {{ $spNetKtn > 0 ? '+' : '' }}{{ number_format($spNetKtn, fmod($spNetKtn, 1) === 0.0 ? 0 : 2, ',', '.') }}
                    <span style="font-size: 0.85rem; font-weight: 600; color: #71717a;">Ktn</span>
                </span>
            </div>
            <div class="kpi-sub-text">
                <span>Total selisih WIP (Kg) &amp; FG (Ktn)</span>
            </div>
        </div>

        <div class="macos-kpi-card">
            <div class="kpi-top-row">
                <span class="kpi-label">Permintaan Cek Ulang</span>
                <span class="kpi-chip {{ $spRevisi > 0 ? 'red' : 'neutral' }}" id="execRevisiChip">{{ $spRevisi }} Item</span>
            </div>
            <div class="kpi-value-big" id="execSelisihRevisi" style="{{ $spRevisi > 0 ? 'color: #b45309;' : 'color: #0f172a;' }}">
                {{ $spRevisi }} <span style="font-size: 0.95rem; font-weight: 600; color: #71717a;">Item</span>
            </div>
            <div class="kpi-sub-text">
                <span>Menunggu hitung ulang lini</span>
            </div>
        </div>

        <div class="macos-kpi-card">
            <div class="kpi-top-row">
                <span class="kpi-label">Sudah Ditinjau</span>
                <span class="kpi-chip green" id="execReviewedChip">{{ $spReviewed }} Selesai</span>
            </div>
            <div class="kpi-value-big" id="execReviewedVal" style="color: #059669;">
                {{ $spReviewed }} <span style="font-size: 0.95rem; font-weight: 600; color: #71717a;">Item</span>
            </div>
            <div class="kpi-sub-text">
                <span>Selisih selesai dicek pimpinan</span>
            </div>
        </div>
    </div>

    <div class="macos-content-section">
        <div class="your-file-toolbar" style="margin-bottom: 0.85rem;">
            <div>
                <div style="font-size: 0.95rem; font-weight: 700; color: #0f172a;">
                    Daftar Pelacakan Selisih Serah Terima
                </div>
            </div>
            <div class="file-toolbar-right-actions">
                <div class="sp-table-search">
                    <svg width="14" height="14" fill="none" stroke="#64748b" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                    <input type="text" id="spSearchInput" placeholder="Cari dokumen, BPPB, barang..." oninput="filterSpRows()">
                </div>
                <select id="spSourceFilter" class="sp-select" onchange="filterSpRows()">
                    <option value="ALL">Semua Proses (WIP &amp; FG)</option>
                    <option value="PRODUKSI">Produksi Olahan (WIP)</option>
                    <option value="PACKAGING">Pengemasan Jadi (FG)</option>
                </select>
            </div>
        </div>

        <div class="file-table-container" style="overflow-x: auto; border: 1px solid #e2e8f0; border-radius: 12px; background: #ffffff;">
            <table class="macos-file-table sp-table-clean">
                <thead>
                    <tr>
                        <th style="width: 12%; text-align: left;">Tanggal &amp; Lini</th>
                        <th style="width: 17%; text-align: left;">Dokumen &amp; BPPB</th>
                        <th style="width: 15%; text-align: left;">Barang (WIP / FG)</th>
                        <th style="width: 11%; text-align: right;">Setor Lini</th>
                        <th style="width: 11%; text-align: right;">Terima Gudang</th>
                        <th style="width: 10%; text-align: center;">Selisih</th>
                        <th style="width: 17%; text-align: left; padding-left: 1.15rem !important;">Catatan Gudang</th>
                        <th style="width: 7%; text-align: center;">Aksi</th>
                    </tr>
                </thead>
                <tbody id="execSelisihTbody">
                    @forelse(($selisihProduksi['rows'] ?? []) as $sr)
                        @php
                            $isRev = ($sr['verif_status'] ?? '') === 'REVISI';
                            $isReviewed = !empty($sr['atasan_reviewed']);
                            $selVal = (float) ($sr['selisih'] ?? 0);
                            $rowIsoDate = (string) ($sr['produksi_tgl_iso'] ?? '');
                            $rowMonth = strlen($rowIsoDate) >= 7 ? substr($rowIsoDate, 0, 7) : '';
                            $searchHay = strtolower(($sr['produksi_tgl'] ?? '') . ' ' . $sr['produksi_no'] . ' ' . $sr['pakai_no'] . ' ' . $sr['barang_nm'] . ' ' . $sr['barang_cd'] . ' ' . $sr['prod_by'] . ' ' . $sr['verif_by'] . ' ' . $sr['lini']);
                        @endphp
                        <tr class="file-row sp-data-row"
                            data-source="{{ $sr['source'] ?? 'PRODUKSI' }}"
                            data-output-id="{{ $sr['output_id'] }}"
                            data-pabrik="{{ $sr['pabrik_cd'] }}"
                            data-date="{{ $rowIsoDate }}"
                            data-selisih="{{ $selVal }}"
                            data-revisi="{{ $isRev ? '1' : '0' }}"
                            data-reviewed="{{ $isReviewed ? '1' : '0' }}"
                            data-search="{{ $searchHay }}"
                            data-json='@json($sr)'
                            style="{{ $isReviewed ? 'display: none;' : '' }}">
                            <td style="white-space: nowrap; color: #475569; text-align: left;">
                                <div style="font-weight: 600; color: #18181b;">{{ $sr['produksi_tgl'] }}</div>
                                <div style="font-size: 0.72rem; color: #71717a;">Shift {{ $sr['shift_cd'] }} &bull; {{ $sr['lini'] }}</div>
                            </td>
                            <td style="white-space: nowrap; text-align: left;">
                                <div>
                                    <span style="font-weight: 700; color: #0f172a;">{{ $sr['produksi_no'] }}</span>
                                    <span style="font-size: 0.66rem; font-weight: 700; padding: 0.08rem 0.4rem; border-radius: 4px; background: #f1f5f9; color: #0f172a; border: 1px solid #cbd5e1; margin-left: 0.25rem;">{{ $sr['pabrik_cd'] }}</span>
                                </div>
                                <div style="font-size: 0.72rem; color: #71717a; margin-top: 0.15rem;">
                                    @if(!empty($sr['pakai_no']))
                                        BPPB: <strong style="color: #3f3f46;">{{ $sr['pakai_no'] }}</strong>
                                    @else
                                        <span style="color: #b45309;">Tanpa BPPB</span>
                                    @endif
                                </div>
                            </td>
                            <td style="text-align: left;">
                                <div style="font-weight: 600; color: #18181b;">{{ $sr['barang_nm'] }}</div>
                                <div style="display: flex; align-items: center; gap: 0.35rem; margin-top: 0.15rem; flex-wrap: wrap;">
                                    @php $isPackRow = ($sr['source'] ?? 'PRODUKSI') === 'PACKAGING'; @endphp
                                    <span style="font-size: 0.64rem; font-weight: 700; padding: 0.05rem 0.35rem; border-radius: 4px; letter-spacing: 0.02em; {{ $isPackRow ? 'background: #f1f5f9; color: #0f172a; border: 1px solid #cbd5e1;' : 'background: #f8fafc; color: #475569; border: 1px solid #e2e8f0;' }}">{{ $isPackRow ? 'FG' : 'WIP' }}</span>
                                    @if(!empty($sr['barang_cd']))
                                        <span style="font-size: 0.72rem; font-family: monospace; color: #71717a;">{{ $sr['barang_cd'] }}</span>
                                    @endif
                                </div>
                            </td>
                            <td style="text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap;">
                                <div style="font-weight: 700; color: #18181b;">{{ number_format((float) $sr['qty_setor'], fmod((float) $sr['qty_setor'], 1) === 0.0 ? 0 : 2, ',', '.') }} {{ $sr['satuan'] }}</div>
                                <div style="font-size: 0.7rem; color: #71717a;">Input: {{ $sr['prod_by'] }}</div>
                            </td>
                            <td style="text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap;">
                                <div style="font-weight: 700; color: #18181b;">
                                    @if($sr['qty_terima'] !== null)
                                        {{ number_format((float) $sr['qty_terima'], fmod((float) $sr['qty_terima'], 1) === 0.0 ? 0 : 2, ',', '.') }} {{ $sr['satuan'] }}
                                    @else
                                        <span style="color: #a1a1aa;">-</span>
                                    @endif
                                </div>
                                @if(!empty($sr['verif_by']))
                                    <div style="font-size: 0.7rem; color: #71717a;">Cek: {{ $sr['verif_by'] }}</div>
                                @endif
                            </td>
                            <td style="text-align: center; white-space: nowrap;">
                                @php
                                    $selBg = $isRev ? '#fffbeb' : ($selVal < 0 ? '#fef2f2' : '#f1f5f9');
                                    $selFg = $isRev ? '#b45309' : ($selVal < 0 ? '#dc2626' : '#0f172a');
                                    $selBd = $isRev ? '#fde68a' : ($selVal < 0 ? '#fecaca' : '#cbd5e1');
                                @endphp
                                <span class="sp-selisih-pill" style="background: {{ $selBg }}; color: {{ $selFg }}; border: 1px solid {{ $selBd }};">
                                    @if($isRev && abs($selVal) <= 0.0001)
                                        Cek Ulang
                                    @else
                                        {{ $selVal > 0 ? '+' : '' }}{{ number_format($selVal, fmod($selVal, 1) === 0.0 ? 0 : 2, ',', '.') }} {{ $sr['satuan'] }}
                                    @endif
                                </span>
                            </td>
                            <td style="max-width: 260px; text-align: left; padding-left: 1.15rem !important;">
                                @if($isReviewed)
                                    <span style="font-size: 0.7rem; font-weight: 700; padding: 0.12rem 0.45rem; border-radius: 4px; background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0;">Sudah Ditinjau</span>
                                @elseif($isRev)
                                    <span style="font-size: 0.7rem; font-weight: 700; padding: 0.12rem 0.45rem; border-radius: 4px; background: #fef2f2; color: #b91c1c; border: 1px solid #fecaca;">Perlu Cek Ulang</span>
                                @else
                                    <span style="font-size: 0.7rem; font-weight: 700; padding: 0.12rem 0.45rem; border-radius: 4px; background: #fffbeb; color: #b45309; border: 1px solid #fde68a;">Selisih Verifikasi</span>
                                @endif
                                @if(!empty($sr['verif_catatan']))
                                    <div style="font-size: 0.74rem; color: #334155; margin-top: 0.25rem; line-height: 1.35;">{{ $sr['verif_catatan'] }}</div>
                                @endif
                            </td>
                            <td style="text-align: center; white-space: nowrap;">
                                <button type="button" class="sp-btn-lacak" onclick="openLacakFromRow(this)">Lacak</button>
                            </td>
                        </tr>
                    @empty
                    @endforelse
                    <tr id="spEmptyRow" style="{{ $spTotal > 0 ? 'display: none;' : '' }}">
                        <td colspan="8" style="text-align: center; padding: 1.75rem; color: #64748b; font-size: 0.84rem;">
                            <span id="spEmptyText">Tidak ada selisih serah terima yang belum ditinjau.</span>
                            <button type="button" id="spEmptyResetBtn" onclick="resetAllSpFilters()" style="display: none; margin-left: 0.5rem; padding: 0.25rem 0.65rem; border-radius: 6px; border: 1px solid #cbd5e1; background: #ffffff; color: #0f172a; font-size: 0.76rem; font-weight: 600; cursor: pointer;">Reset Filter</button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

</div>

{{-- MODAL PELACAKAN KRONOLOGIS (BPPB -> PRODUKSI -> GUDANG -> TINJAUAN PIMPINAN) --}}
<div id="modalLacakSelisih" style="display: none; position: fixed; inset: 0; background: rgba(15,23,42,0.58); z-index: 9999; align-items: center; justify-content: center; padding: 1.25rem;">
    <div style="background: #fff; border-radius: 12px; width: 100%; max-width: 760px; max-height: 92vh; display: flex; flex-direction: column; box-shadow: 0 20px 25px -5px rgba(0,0,0,0.22); overflow: hidden;">
        <div style="padding: 1rem 1.25rem; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center;">
            <div>
                <h3 style="margin: 0; font-size: 1rem; font-weight: 800; color: #0f172a;">Pelacakan Sumber Selisih</h3>
                <div id="lacakSubtitle" style="font-size: 0.76rem; color: #64748b; margin-top: 0.15rem;">-</div>
            </div>
            <button type="button" onclick="closeLacakModal()" style="background: none; border: none; font-size: 1.35rem; cursor: pointer; color: #64748b;">&times;</button>
        </div>
        <div id="lacakBody" style="padding: 1.15rem 1.25rem; overflow-y: auto; display: flex; flex-direction: column; gap: 0.85rem; background: #f8fafc;"></div>
        <div id="lacakFooter" style="padding: 1rem 1.25rem; background: #ffffff; border-top: 1px solid #e2e8f0; display: flex; flex-direction: column; gap: 0.75rem;">
            <div id="lacakReviewNoteWrap" style="display: flex; flex-direction: column; gap: 0.35rem;">
                <label for="lacakAtasanCatatan" style="font-size: 0.78rem; font-weight: 700; color: #0f172a;">
                    Catatan Tinjauan Pimpinan <span style="font-weight: 500; color: #64748b;">(Opsional)</span>
                </label>
                <textarea id="lacakAtasanCatatan" rows="2" class="sp-note-textarea" placeholder="Tulis catatan atau arahan tindak lanjut pimpinan terkait selisih ini..."></textarea>
            </div>
            <div style="display: flex; justify-content: flex-end; align-items: center; gap: 0.55rem; flex-wrap: wrap;">
                <button type="button" onclick="closeLacakModal()" class="sp-btn-secondary">Tutup</button>
                <button type="button" id="btnTandaiDitinjau" onclick="submitTandaiDitinjau()" class="sp-btn-primary">
                    Tandai Sudah Ditinjau
                </button>
            </div>
        </div>
    </div>
</div>

<script>
    (function () {
        let spType = 'UNREVIEWED';
        let activeLacakOutputId = null;
        let activeLacakSource = 'PRODUKSI';
        const fmtNum = v => Number(v).toLocaleString('id-ID', { maximumFractionDigits: 2 });
        const esc = s => String(s ?? '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));

        window.setSpPabrikFilter = function (pabrik, btn) {
            const hidden = document.getElementById('spPabrikFilter');
            if (hidden) hidden.value = pabrik;
            document.querySelectorAll('#spPabrikSwitch .sp-pabrik-btn').forEach(b => b.classList.remove('active'));
            if (btn) btn.classList.add('active');
            window.filterSpRows();
        };

        window.setSpTypeFilter = function (type, btn) {
            spType = type;
            document.querySelectorAll('#spTypePills .btn-tab-pill').forEach(b => b.classList.remove('active'));
            if (btn) btn.classList.add('active');
            window.filterSpRows();
        };

        const MONTH_FULL_ID = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
        const MONTH_SHORT_ID = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
        let spDatePreset = 'ALL';
        let spCalYear = new Date().getFullYear();
        let spCalMonth = new Date().getMonth();
        let spCalView = 'DAYS'; // 'DAYS' | 'MONTHS' | 'YEARS'
        let spDraftFrom = '';
        let spDraftTo = '';

        function fmtIsoLocal(d) {
            const y = d.getFullYear();
            const m = String(d.getMonth() + 1).padStart(2, '0');
            const day = String(d.getDate()).padStart(2, '0');
            return `${y}-${m}-${day}`;
        }

        function fmtPrettyId(iso, withYear = true) {
            if (!iso || iso.length < 10) return '';
            const [y, m, d] = iso.split('-');
            const mTxt = MONTH_SHORT_ID[parseInt(m, 10) - 1] || m;
            return withYear ? `${d} ${mTxt} ${y}` : `${d} ${mTxt}`;
        }

        function updateDpSummary() {
            const sumEl = document.getElementById('spDpSummary');
            if (!sumEl) return;
            if (!spDraftFrom && !spDraftTo) {
                sumEl.textContent = 'Semua periode';
            } else if (spDraftFrom && (!spDraftTo || spDraftFrom === spDraftTo)) {
                sumEl.textContent = fmtPrettyId(spDraftFrom, true);
            } else {
                const sameYear = spDraftFrom.slice(0, 4) === spDraftTo.slice(0, 4);
                sumEl.textContent = `${fmtPrettyId(spDraftFrom, !sameYear)} – ${fmtPrettyId(spDraftTo, true)}`;
            }
        }

        function renderSpCalendar() {
            const titleEl = document.getElementById('spCalMonthTitle');
            const weekdaysEl = document.getElementById('spCalWeekdays');
            const daysEl = document.getElementById('spCalDays');
            if (!daysEl) return;

            if (spCalView === 'MONTHS') {
                if (titleEl) titleEl.textContent = `${spCalYear}`;
                if (weekdaysEl) weekdaysEl.style.display = 'none';
                daysEl.className = 'sp-dp-grid-12';
                daysEl.innerHTML = MONTH_SHORT_ID.map((mName, idx) =>
                    `<button type="button" class="sp-dp-cell-lg ${idx === spCalMonth ? 'is-current' : ''}" onclick="selectSpCalMonth(${idx})">${mName}</button>`
                ).join('');
                updateDpSummary();
                return;
            }

            if (spCalView === 'YEARS') {
                const startYear = Math.floor(spCalYear / 12) * 12;
                const endYear = startYear + 11;
                if (titleEl) titleEl.textContent = `${startYear} – ${endYear}`;
                if (weekdaysEl) weekdaysEl.style.display = 'none';
                daysEl.className = 'sp-dp-grid-12';
                let yHtml = '';
                for (let y = startYear; y <= endYear; y++) {
                    yHtml += `<button type="button" class="sp-dp-cell-lg ${y === spCalYear ? 'is-current' : ''}" onclick="selectSpCalYear(${y})">${y}</button>`;
                }
                daysEl.innerHTML = yHtml;
                updateDpSummary();
                return;
            }

            if (titleEl) titleEl.textContent = `${MONTH_FULL_ID[spCalMonth]} ${spCalYear}`;
            if (weekdaysEl) weekdaysEl.style.display = 'grid';
            daysEl.className = 'sp-dp-days';

            const todayIso = fmtIsoLocal(new Date());
            const firstDow = new Date(spCalYear, spCalMonth, 1).getDay();
            const daysInMonth = new Date(spCalYear, spCalMonth + 1, 0).getDate();
            const prevMonthDays = new Date(spCalYear, spCalMonth, 0).getDate();
            const effTo = spDraftTo || spDraftFrom;

            let html = '';
            for (let i = firstDow - 1; i >= 0; i--) {
                const d = prevMonthDays - i;
                const dt = new Date(spCalYear, spCalMonth - 1, d);
                html += renderDayCell(fmtIsoLocal(dt), d, true, todayIso, spDraftFrom, effTo);
            }
            for (let d = 1; d <= daysInMonth; d++) {
                const dt = new Date(spCalYear, spCalMonth, d);
                html += renderDayCell(fmtIsoLocal(dt), d, false, todayIso, spDraftFrom, effTo);
            }
            const totalCells = firstDow + daysInMonth;
            const trailing = (7 - (totalCells % 7)) % 7;
            for (let d = 1; d <= trailing; d++) {
                const dt = new Date(spCalYear, spCalMonth + 1, d);
                html += renderDayCell(fmtIsoLocal(dt), d, true, todayIso, spDraftFrom, effTo);
            }
            daysEl.innerHTML = html;
            updateDpSummary();
        }

        function renderDayCell(iso, dayNum, isOutside, todayIso, fromIso, toIso) {
            const cls = ['sp-dp-day'];
            if (isOutside) cls.push('is-outside');
            if (iso === todayIso) cls.push('is-today');
            if (fromIso && toIso) {
                if (iso === fromIso) cls.push('is-start');
                if (iso === toIso) cls.push('is-end');
                if (iso > fromIso && iso < toIso) cls.push('in-range');
            }
            return `<button type="button" class="${cls.join(' ')}" onclick="pickSpCalDay('${iso}')">${dayNum}</button>`;
        }

        window.cycleSpCalView = function () {
            if (spCalView === 'DAYS') spCalView = 'MONTHS';
            else if (spCalView === 'MONTHS') spCalView = 'YEARS';
            else spCalView = 'DAYS';
            renderSpCalendar();
        };

        window.selectSpCalMonth = function (mIdx) {
            spCalMonth = mIdx;
            spCalView = 'DAYS';
            renderSpCalendar();
        };

        window.selectSpCalYear = function (yr) {
            spCalYear = yr;
            spCalView = 'MONTHS';
            renderSpCalendar();
        };

        window.shiftSpCalNav = function (delta) {
            if (spCalView === 'MONTHS') {
                spCalYear += delta;
            } else if (spCalView === 'YEARS') {
                spCalYear += delta * 12;
            } else {
                spCalMonth += delta;
                if (spCalMonth < 0) { spCalMonth = 11; spCalYear--; }
                else if (spCalMonth > 11) { spCalMonth = 0; spCalYear++; }
            }
            renderSpCalendar();
        };

        window.pickSpCalDay = function (iso) {
            spDatePreset = 'CUSTOM';
            if (!spDraftFrom || (spDraftFrom && spDraftTo)) {
                spDraftFrom = iso;
                spDraftTo = '';
            } else if (iso < spDraftFrom) {
                spDraftTo = spDraftFrom;
                spDraftFrom = iso;
            } else {
                spDraftTo = iso;
            }
            document.querySelectorAll('#spDatePopover .sp-dp-preset').forEach(b => b.classList.remove('active'));
            renderSpCalendar();
        };

        function updateSpDateTriggerUI() {
            const trigger = document.getElementById('spDateTrigger');
            const label = document.getElementById('spDateTriggerLabel');
            const from = document.getElementById('spDateFrom')?.value || '';
            const to = document.getElementById('spDateTo')?.value || '';

            document.querySelectorAll('#spDatePopover .sp-dp-preset').forEach(b => {
                b.classList.toggle('active', b.dataset.preset === spDatePreset);
            });

            if (spDatePreset === 'ALL' && !from && !to) {
                if (label) label.textContent = 'Semua Tanggal';
                if (trigger) trigger.classList.remove('is-active');
                return;
            }

            if (trigger) trigger.classList.add('is-active');
            if (!label) return;
            if (spDatePreset === 'TODAY') label.textContent = 'Hari Ini';
            else if (spDatePreset === '7D') label.textContent = '7 Hari Terakhir';
            else if (spDatePreset === '30D') label.textContent = '30 Hari Terakhir';
            else if (spDatePreset === 'MONTH') label.textContent = 'Bulan Ini';
            else if (spDatePreset === 'LAST_MONTH') label.textContent = 'Bulan Lalu';
            else if (from && to && from !== to) {
                const sameYear = from.slice(0, 4) === to.slice(0, 4);
                label.textContent = `${fmtPrettyId(from, !sameYear)} – ${fmtPrettyId(to, true)}`;
            } else if (from) {
                label.textContent = fmtPrettyId(from, true);
            }
        }

        window.toggleSpDatePopover = function (e) {
            if (e) e.stopPropagation();
            const pop = document.getElementById('spDatePopover');
            if (!pop) return;
            const willOpen = !pop.classList.contains('open');
            if (willOpen) {
                spCalView = 'DAYS';
                spDraftFrom = document.getElementById('spDateFrom')?.value || '';
                spDraftTo = document.getElementById('spDateTo')?.value || '';
                const focusIso = spDraftTo || spDraftFrom;
                if (focusIso && focusIso.length >= 10) {
                    spCalYear = parseInt(focusIso.slice(0, 4), 10);
                    spCalMonth = parseInt(focusIso.slice(5, 7), 10) - 1;
                } else {
                    const now = new Date();
                    spCalYear = now.getFullYear();
                    spCalMonth = now.getMonth();
                }
                renderSpCalendar();
            }
            pop.classList.toggle('open');
        };

        window.closeSpDatePopover = function () {
            const pop = document.getElementById('spDatePopover');
            if (pop) pop.classList.remove('open');
        };

        window.clearSpDateInline = function (e) {
            if (e) e.stopPropagation();
            window.applySpDatePreset('ALL');
        };

        window.commitSpDatePicker = function () {
            const fromEl = document.getElementById('spDateFrom');
            const toEl = document.getElementById('spDateTo');
            const finalFrom = spDraftFrom;
            const finalTo = spDraftTo || spDraftFrom;
            if (fromEl) fromEl.value = finalFrom;
            if (toEl) toEl.value = finalTo;
            if (!finalFrom && !finalTo) spDatePreset = 'ALL';
            updateSpDateTriggerUI();
            window.filterSpRows();
            window.closeSpDatePopover();
        };

        window.applySpDatePreset = function (preset) {
            spDatePreset = preset;
            const fromEl = document.getElementById('spDateFrom');
            const toEl = document.getElementById('spDateTo');
            const today = new Date();
            let f = '';
            let t = '';

            if (preset === 'TODAY') {
                f = t = fmtIsoLocal(today);
            } else if (preset === '7D') {
                const start = new Date(today);
                start.setDate(start.getDate() - 7);
                f = fmtIsoLocal(start);
                t = fmtIsoLocal(today);
            } else if (preset === '30D') {
                const start = new Date(today);
                start.setDate(start.getDate() - 30);
                f = fmtIsoLocal(start);
                t = fmtIsoLocal(today);
            } else if (preset === 'MONTH') {
                f = fmtIsoLocal(new Date(today.getFullYear(), today.getMonth(), 1));
                t = fmtIsoLocal(today);
            } else if (preset === 'LAST_MONTH') {
                f = fmtIsoLocal(new Date(today.getFullYear(), today.getMonth() - 1, 1));
                t = fmtIsoLocal(new Date(today.getFullYear(), today.getMonth(), 0));
            }

            spDraftFrom = f;
            spDraftTo = t;
            if (fromEl) fromEl.value = f;
            if (toEl) toEl.value = t;
            updateSpDateTriggerUI();
            window.filterSpRows();
            window.closeSpDatePopover();
        };

        document.addEventListener('click', function (e) {
            const wrap = document.getElementById('spDatePopoverWrap');
            if (wrap && !wrap.contains(e.target)) {
                window.closeSpDatePopover();
            }
        });

        window.resetAllSpFilters = function () {
            const srcEl = document.getElementById('spSourceFilter');
            const pabEl = document.getElementById('spPabrikFilter');
            const fromEl = document.getElementById('spDateFrom');
            const toEl = document.getElementById('spDateTo');
            const qEl = document.getElementById('spSearchInput');
            if (srcEl) srcEl.value = 'ALL';
            if (pabEl) pabEl.value = 'ALL';
            document.querySelectorAll('#spPabrikSwitch .sp-pabrik-btn').forEach(b => {
                b.classList.toggle('active', b.dataset.pabrik === 'ALL');
            });
            if (fromEl) fromEl.value = '';
            if (toEl) toEl.value = '';
            if (qEl) qEl.value = '';
            spDraftFrom = '';
            spDraftTo = '';
            spDatePreset = 'ALL';
            updateSpDateTriggerUI();
            window.filterSpRows();
        };

        window.filterSpRows = function () {
            const src = document.getElementById('spSourceFilter')?.value || 'ALL';
            const pab = document.getElementById('spPabrikFilter')?.value || 'ALL';
            const dateFrom = document.getElementById('spDateFrom')?.value || '';
            const dateTo = document.getElementById('spDateTo')?.value || '';
            const q = (document.getElementById('spSearchInput')?.value || '').trim().toLowerCase();
            let visibleCount = 0;

            document.querySelectorAll('#execSelisihTbody tr.sp-data-row').forEach(tr => {
                const rSrc = tr.dataset.source || 'PRODUKSI';
                const rPab = tr.dataset.pabrik || '';
                const rDate = tr.dataset.date || '';
                const rSel = parseFloat(tr.dataset.selisih || '0');
                const rRev = tr.dataset.revisi === '1';
                const rReviewed = tr.dataset.reviewed === '1';
                const rHay = tr.dataset.search || '';
                let ok = true;

                if (spType === 'REVIEWED') {
                    if (!rReviewed) ok = false;
                } else {
                    if (rReviewed) ok = false;
                    if (spType === 'MINUS' && !(rSel < -0.0001)) ok = false;
                    if (spType === 'PLUS' && !(rSel > 0.0001)) ok = false;
                    if (spType === 'REVISI' && !rRev) ok = false;
                }
                if (src !== 'ALL' && rSrc !== src) ok = false;
                if (pab !== 'ALL' && rPab !== pab) ok = false;
                if (dateFrom && (!rDate || rDate < dateFrom)) ok = false;
                if (dateTo && (!rDate || rDate > dateTo)) ok = false;
                if (q && !rHay.includes(q)) ok = false;

                tr.style.display = ok ? '' : 'none';
                if (ok) visibleCount++;
            });

            const emptyRow = document.getElementById('spEmptyRow');
            const emptyText = document.getElementById('spEmptyText');
            const emptyReset = document.getElementById('spEmptyResetBtn');
            if (emptyRow) {
                emptyRow.style.display = visibleCount === 0 ? '' : 'none';
                if (visibleCount === 0 && emptyText) {
                    const hasExtraFilter = src !== 'ALL' || pab !== 'ALL' || Boolean(dateFrom) || Boolean(dateTo) || Boolean(q);
                    if (hasExtraFilter) {
                        emptyText.textContent = 'Tidak ada data yang cocok dengan kombinasi filter & tanggal yang dipilih.';
                    } else if (spType === 'REVIEWED') {
                        emptyText.textContent = 'Belum ada data selisih yang sudah ditinjau.';
                    } else if (spType === 'REVISI') {
                        emptyText.textContent = 'Tidak ada item yang sedang perlu cek ulang.';
                    } else if (spType === 'MINUS') {
                        emptyText.textContent = 'Tidak ada selisih minus yang belum ditinjau.';
                    } else if (spType === 'PLUS') {
                        emptyText.textContent = 'Tidak ada selisih plus yang belum ditinjau.';
                    } else {
                        emptyText.textContent = 'Tidak ada selisih serah terima yang belum ditinjau.';
                    }
                    if (emptyReset) emptyReset.style.display = hasExtraFilter ? 'inline-flex' : 'none';
                }
            }
        };

        window.openLacakFromRow = function (btn) {
            const tr = btn.closest('tr.sp-data-row');
            if (!tr || !tr.dataset.json) return;
            let sr;
            try { sr = JSON.parse(tr.dataset.json); } catch (e) { return; }

            activeLacakOutputId = sr.output_id;
            activeLacakSource = sr.source || 'PRODUKSI';
            const isPack = activeLacakSource === 'PACKAGING';
            const isRev = sr.verif_status === 'REVISI';
            const selVal = Number(sr.selisih || 0);
            const selTxt = (isRev && Math.abs(selVal) <= 0.0001)
                ? 'Perlu Cek Ulang'
                : `${selVal > 0 ? '+' : ''}${fmtNum(selVal)} ${sr.satuan}`;

            const liniLabel = sr.lini
                ? (String(sr.lini).toLowerCase().startsWith('lini ') ? sr.lini : `Lini ${sr.lini}`)
                : '-';
            document.getElementById('lacakSubtitle').textContent =
                `${sr.produksi_no} • ${sr.pabrik_cd} • Shift ${sr.shift_cd} • ${liniLabel} • Batch: ${sr.batch_no} • Gudang: ${sr.gudang_nm}`;

            const reviewNoteWrap = document.getElementById('lacakReviewNoteWrap');
            const btnReview = document.getElementById('btnTandaiDitinjau');
            const catatanInp = document.getElementById('lacakAtasanCatatan');
            if (catatanInp) catatanInp.value = '';
            if (reviewNoteWrap) {
                reviewNoteWrap.style.display = sr.atasan_reviewed ? 'none' : 'flex';
            }
            if (btnReview) {
                btnReview.style.display = sr.atasan_reviewed ? 'none' : 'inline-flex';
            }

            const bppbHtml = sr.pakai_no
                ? `
                    <div style="display:flex;justify-content:space-between;flex-wrap:wrap;gap:0.4rem;margin-bottom:0.45rem;">
                        <div><strong>${esc(sr.pakai_no)}</strong> (${esc(sr.pakai_tgl)})</div>
                        <span style="font-size:0.72rem;color:#64748b;">Dikeluarkan oleh: <strong style="color:#0f172a;">${esc(sr.pakai_by)}</strong>${sr.pakai_at ? ' · ' + esc(sr.pakai_at) : ''}</span>
                    </div>
                    <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:6px;padding:0.45rem 0.65rem;font-size:0.76rem;display:flex;flex-direction:column;gap:0.2rem;">
                        ${(sr.pakai_items && sr.pakai_items.length)
                            ? sr.pakai_items.map(it => `<div style="display:flex;justify-content:space-between;gap:0.5rem;"><span>&bull; ${esc(it.nama)} <span style="color:#64748b;font-family:monospace;">(${esc(it.batch)})</span></span><strong>${esc(it.qty)} ${esc(it.sat)}</strong></div>`).join('')
                            : '<span style="color:#64748b;">Tidak ada rincian bahan.</span>'}
                    </div>
                `
                : `<div style="font-size:0.78rem;color:#b45309;">Dokumen hasil produksi ini belum terhubung ke SPK Masak / BPPB.</div>`;

            let totalSetorDoc = 0;
            let totalTerimaDoc = 0;
            let totalSelisihDoc = 0;
            if (Array.isArray(sr.doc_outputs)) {
                sr.doc_outputs.forEach(o => {
                    totalSetorDoc += Number(o.qty_setor || 0);
                    totalTerimaDoc += Number(o.qty_terima !== null ? o.qty_terima : o.qty_setor || 0);
                    totalSelisihDoc += Number(o.selisih || 0);
                });
            }

            const docOutputsHtml = (Array.isArray(sr.doc_outputs) && sr.doc_outputs.length)
                ? `<div style="margin-top:0.55rem;border:1px solid #e2e8f0;border-radius:6px;overflow:hidden;">
                    <table style="width:100%;border-collapse:collapse;font-size:0.75rem;">
                        <thead>
                            <tr style="background:#f8fafc;border-bottom:1px solid #e2e8f0;color:#475569;">
                                <th style="padding:0.38rem 0.6rem;text-align:left;">Seluruh Item dalam Dokumen</th>
                                <th style="padding:0.38rem 0.6rem;text-align:right;">Setor</th>
                                <th style="padding:0.38rem 0.6rem;text-align:right;">Terima</th>
                                <th style="padding:0.38rem 0.6rem;text-align:right;">Selisih</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${sr.doc_outputs.map(o => {
                                const isCur = Number(o.output_id) === Number(sr.output_id);
                                const oSel = Number(o.selisih || 0);
                                const oCol = Math.abs(oSel) > 0.0001 ? (oSel < 0 ? '#dc2626' : '#0369a1') : '#047857';
                                return `<tr style="border-bottom:1px solid #f1f5f9;background:${isCur ? '#fffbeb' : '#fff'};">
                                    <td style="padding:0.38rem 0.6rem;font-weight:${isCur ? '700' : '500'};color:#0f172a;">${esc(o.barang_nm)} ${isCur ? '<span style="font-size:0.65rem;color:#b45309;">(Disorot)</span>' : ''}</td>
                                    <td style="padding:0.38rem 0.6rem;text-align:right;font-variant-numeric:tabular-nums;">${fmtNum(o.qty_setor)} ${esc(o.satuan)}</td>
                                    <td style="padding:0.38rem 0.6rem;text-align:right;font-variant-numeric:tabular-nums;">${o.qty_terima !== null ? (fmtNum(o.qty_terima) + ' ' + esc(o.satuan)) : '-'}</td>
                                    <td style="padding:0.38rem 0.6rem;text-align:right;font-weight:700;color:${oCol};font-variant-numeric:tabular-nums;">${Math.abs(oSel) > 0.0001 ? ((oSel > 0 ? '+' : '') + fmtNum(oSel) + ' ' + esc(o.satuan)) : 'Sesuai'}</td>
                                </tr>`;
                            }).join('')}
                        </tbody>
                        <tfoot>
                            <tr style="background:#f8fafc;border-top:1px solid #cbd5e1;font-weight:800;color:#0f172a;">
                                <td style="padding:0.4rem 0.6rem;">Total Dokumen (${sr.doc_outputs.length} item)</td>
                                <td style="padding:0.4rem 0.6rem;text-align:right;font-variant-numeric:tabular-nums;">${fmtNum(totalSetorDoc)}</td>
                                <td style="padding:0.4rem 0.6rem;text-align:right;font-variant-numeric:tabular-nums;">${fmtNum(totalTerimaDoc)}</td>
                                <td style="padding:0.4rem 0.6rem;text-align:right;font-variant-numeric:tabular-nums;color:${Math.abs(totalSelisihDoc) > 0.0001 ? (totalSelisihDoc < 0 ? '#dc2626' : '#0369a1') : '#047857'};">${Math.abs(totalSelisihDoc) > 0.0001 ? ((totalSelisihDoc > 0 ? '+' : '') + fmtNum(totalSelisihDoc)) : '0'}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>`
                : '';

            const atasanStatusHtml = sr.atasan_reviewed
                ? `<div style="margin-top:0.45rem;font-size:0.78rem;color:#065f46;background:#ecfdf5;padding:0.5rem 0.7rem;border-radius:6px;border:1px solid #a7f3d0;">
                    <strong>✓ Sudah Ditinjau Pimpinan:</strong> ${esc(sr.atasan_by)} (${esc(sr.atasan_at)})
                    ${sr.atasan_catatan ? `<div style="margin-top:0.2rem;color:#047857;">Catatan: ${esc(sr.atasan_catatan)}</div>` : ''}
                </div>`
                : '';

            document.getElementById('lacakBody').innerHTML = `
                <div class="sp-timeline-step">
                    <div style="font-size:0.82rem;font-weight:800;color:#0f172a;margin-bottom:0.45rem;">
                        <span class="sp-step-badge">1</span>${isPack ? 'Pengeluaran Bahan / WIP (Gudang &rarr; Lini Packaging)' : 'Pengeluaran Bahan Baku (Gudang &rarr; Produksi)'}
                    </div>
                    <div style="font-size:0.8rem;color:#334155;">${bppbHtml}</div>
                </div>

                <div class="sp-timeline-step">
                    <div style="font-size:0.82rem;font-weight:800;color:#0f172a;margin-bottom:0.45rem;">
                        <span class="sp-step-badge">2</span>${isPack ? 'Input Hasil Pengemasan FG (Lini Packaging)' : 'Input Hasil Produksi (Pihak Produksi)'}
                    </div>
                    <div style="font-size:0.8rem;color:#334155;display:grid;grid-template-columns:1fr 1fr;gap:0.45rem;">
                        <div>Penginput: <strong>${esc(sr.prod_by)}</strong></div>
                        <div>Waktu Input: <strong>${esc(sr.prod_at || '-')}</strong></div>
                        <div>${isPack ? 'Produk Jadi (FG)' : 'Barang WIP'}: <strong>${esc(sr.barang_nm)}</strong></div>
                        <div>${isPack ? 'Qty Setor Packaging' : 'Qty Setor Produksi'}: <strong>${fmtNum(sr.qty_setor)} ${esc(sr.satuan)}</strong></div>
                    </div>
                    ${sr.prod_catatan ? `<div style="margin-top:0.4rem;font-size:0.76rem;color:#475569;background:#f8fafc;padding:0.4rem 0.6rem;border-radius:6px;border:1px solid #e2e8f0;">Catatan: ${esc(sr.prod_catatan)}</div>` : ''}
                    ${docOutputsHtml}
                </div>

                <div class="sp-timeline-step" style="border-color:${sr.atasan_reviewed ? '#a7f3d0' : (isRev ? '#fecaca' : '#fde68a')};">
                    <div style="font-size:0.82rem;font-weight:800;color:#0f172a;margin-bottom:0.45rem;">
                        <span class="sp-step-badge">3</span>${isPack ? 'Verifikasi Penerimaan Aktual (Gudang FG)' : 'Verifikasi Penerimaan Aktual (Pihak Gudang)'}
                    </div>
                    <div style="font-size:0.8rem;color:#334155;display:grid;grid-template-columns:1fr 1fr;gap:0.45rem;">
                        <div>Verifikator Gudang: <strong>${esc(sr.verif_by || '-')}</strong></div>
                        <div>Waktu Verifikasi: <strong>${esc(sr.verif_at || '-')}</strong></div>
                        <div>Qty Terima Gudang: <strong>${sr.qty_terima !== null ? fmtNum(sr.qty_terima) + ' ' + esc(sr.satuan) : '-'}</strong></div>
                        <div>Selisih: <strong style="color:${isRev ? '#b45309' : (selVal < 0 ? '#dc2626' : '#0369a1')};">${esc(selTxt)}</strong></div>
                    </div>
                    <div style="margin-top:0.55rem;background:#fffbeb;padding:0.6rem 0.8rem;border-radius:8px;border:1px solid #fcd34d;border-left:3px solid #d97706;">
                        <div style="font-size:0.7rem;font-weight:700;color:#92400e;text-transform:uppercase;letter-spacing:0.03em;margin-bottom:0.2rem;">Catatan Gudang</div>
                        <div style="font-size:0.82rem;color:#0f172a;line-height:1.45;">${sr.verif_catatan ? esc(sr.verif_catatan) : '<span style="color:#64748b;">Tidak ada catatan tambahan.</span>'}</div>
                    </div>
                    ${atasanStatusHtml}
                </div>
            `;

            document.getElementById('modalLacakSelisih').style.display = 'flex';
        };

        window.closeLacakModal = function () {
            document.getElementById('modalLacakSelisih').style.display = 'none';
            activeLacakOutputId = null;
        };

        window.submitTandaiDitinjau = async function () {
            if (!activeLacakOutputId) return;
            const btn = document.getElementById('btnTandaiDitinjau');
            const catatan = document.getElementById('lacakAtasanCatatan')?.value || '';
            if (btn) {
                btn.disabled = true;
                btn.textContent = 'Menyimpan...';
            }

            try {
                const urlTpl = activeLacakSource === 'PACKAGING'
                    ? @json(route('gudang.po.approval_center.selisih_packaging_review', ['packId' => 999999]))
                    : @json(route('gudang.po.approval_center.selisih_produksi_review', ['outputId' => 999999]));
                const url = urlTpl.replace('999999', String(activeLacakOutputId));
                const res = await fetch(url, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
                    },
                    body: JSON.stringify({ atasan_catatan: catatan })
                });
                const json = await res.json();
                if (!res.ok || json.status !== 'success') {
                    alert(json.message || 'Gagal menandai sudah ditinjau.');
                    return;
                }

                // Update row state locally & refresh KPI cards + sidebar badge
                const rowEl = document.querySelector(`#execSelisihTbody tr.sp-data-row[data-source="${activeLacakSource}"][data-output-id="${activeLacakOutputId}"]`);
                if (rowEl && json.data && Array.isArray(json.data.rows)) {
                    const updatedSr = json.data.rows.find(r => (r.source || 'PRODUKSI') === activeLacakSource && Number(r.output_id) === Number(activeLacakOutputId));
                    if (updatedSr) {
                        rowEl.dataset.reviewed = '1';
                        rowEl.dataset.json = JSON.stringify(updatedSr);
                        const statusCell = rowEl.children[6];
                        if (statusCell) {
                            statusCell.innerHTML = `<span style="font-size: 0.7rem; font-weight: 700; padding: 0.12rem 0.45rem; border-radius: 4px; background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0;">Sudah Ditinjau</span>` +
                                (updatedSr.verif_catatan ? `<div style="font-size: 0.74rem; color: #334155; margin-top: 0.25rem; line-height: 1.35;">${esc(updatedSr.verif_catatan)}</div>` : '');
                        }
                    }
                }

                if (json.data) {
                    const d = json.data;
                    const total = Number(d.total_item || 0);
                    const revisi = Number(d.total_revisi || 0);
                    const reviewed = Number(d.total_reviewed || 0);
                    const net = Number(d.net_selisih_kg || 0);
                    const netKtn = Number(d.net_selisih_ktn || 0);

                    const chip = document.getElementById('execSelisihChip');
                    const val = document.getElementById('execSelisihVal');
                    const netEl = document.getElementById('execSelisihNet');
                    const revEl = document.getElementById('execSelisihRevisi');
                    const revChip = document.getElementById('execRevisiChip');
                    const revdEl = document.getElementById('execReviewedVal');
                    const revdChip = document.getElementById('execReviewedChip');
                    const sbBadge = document.getElementById('sidebarSelisihBadge');

                    if (chip) {
                        chip.className = 'kpi-chip ' + (total > 0 ? 'red' : 'green');
                        chip.textContent = total > 0 ? 'Perlu Pengecekan' : 'Semua Aman';
                    }
                    if (val) {
                        val.style.color = total > 0 ? '#dc2626' : '#059669';
                        val.innerHTML = `${total} <span style="font-size: 0.95rem; font-weight: 600; color: #71717a;">Item</span>`;
                    }
                    if (netEl) {
                        const wipCol = net < 0 ? '#dc2626' : '#0f172a';
                        const fgCol = netKtn < 0 ? '#dc2626' : '#0f172a';
                        netEl.innerHTML = `<span style="color:${wipCol};">${net > 0 ? '+' : ''}${fmtNum(net)} <span style="font-size:0.85rem;font-weight:600;color:#71717a;">Kg</span></span><span style="font-size:1rem;font-weight:400;color:#cbd5e1;">|</span><span style="color:${fgCol};">${netKtn > 0 ? '+' : ''}${fmtNum(netKtn)} <span style="font-size:0.85rem;font-weight:600;color:#71717a;">Ktn</span></span>`;
                    }
                    if (revEl) {
                        revEl.style.color = revisi > 0 ? '#b45309' : '#0f172a';
                        revEl.innerHTML = `${revisi} <span style="font-size: 0.95rem; font-weight: 600; color: #71717a;">Item</span>`;
                    }
                    if (revChip) {
                        revChip.className = 'kpi-chip ' + (revisi > 0 ? 'red' : 'neutral');
                        revChip.textContent = `${revisi} Item`;
                    }
                    if (revdEl) {
                        revdEl.innerHTML = `${reviewed} <span style="font-size: 0.95rem; font-weight: 600; color: #71717a;">Item</span>`;
                    }
                    if (revdChip) {
                        revdChip.textContent = `${reviewed} Selesai`;
                    }
                    if (sbBadge) {
                        if (total <= 0) {
                            sbBadge.style.display = 'none';
                        } else {
                            sbBadge.textContent = total;
                        }
                    }
                }

                window.closeLacakModal();
                window.filterSpRows();
            } catch (err) {
                alert('Terjadi gangguan koneksi.');
            } finally {
                if (btn) {
                    btn.disabled = false;
                    btn.textContent = 'Tandai Sudah Ditinjau';
                }
            }
        };

        window.filterSpRows();
    })();
</script>
@endsection

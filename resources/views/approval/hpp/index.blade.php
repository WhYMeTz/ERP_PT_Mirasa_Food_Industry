@extends('layouts.executive')

@section('title', 'Laporan HPP Terpadu - Portal Pimpinan')

@section('content')
<style>
    .hp-kpi-row {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 0.9rem;
        margin-bottom: 1.15rem;
    }
    .hp-kpi-row .kpi-chip.amber {
        background: #fffbeb;
        color: #b45309;
        border: 1px solid #fde68a;
    }
    .hp-kpi-row .kpi-chip.red {
        background: #fef2f2;
        color: #dc2626;
        border: 1px solid #fecaca;
    }
    @media (max-width: 1100px) {
        .hp-kpi-row { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    @media (max-width: 640px) {
        .hp-kpi-row { grid-template-columns: 1fr; }
    }

    /* OPEN-CANVAS EXECUTIVE HEADER (SELARAS LAPORAN PENJUALAN PORTAL ATASAN) */
    .hp-exec-header {
        background: transparent;
        border: none;
        border-radius: 0;
        margin-bottom: 1.25rem;
        overflow: visible;
    }
    .hp-exec-header-top {
        display: flex;
        align-items: flex-end;
        justify-content: space-between;
        gap: 1rem;
        flex-wrap: wrap;
        padding: 0;
    }
    .hp-header-left {
        display: flex;
        flex-direction: column;
        align-items: flex-start;
        gap: 0.25rem;
    }
    .hp-kicker {
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
        font-size: 0.72rem;
        font-weight: 600;
        color: #71717a;
    }
    .hp-kicker-dot {
        width: 6px;
        height: 6px;
        border-radius: 9999px;
        background: #18181b;
    }
    .hp-title-row {
        display: flex;
        align-items: center;
        gap: 0.65rem;
        flex-wrap: wrap;
    }
    .hp-title {
        font-size: 1.65rem;
        font-weight: 700;
        color: #18181b;
        letter-spacing: -0.03em;
        line-height: 1.2;
        margin: 0;
    }
    .hp-period-pill {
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
    .hp-controls-right {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        flex-wrap: wrap;
    }
    .hp-pabrik-switch {
        display: inline-flex;
        align-items: center;
        background: #f4f4f5;
        border: 1px solid #e4e4e7;
        border-radius: 10px;
        padding: 3px;
        gap: 2px;
        overflow: hidden;
    }
    .hp-pabrik-btn {
        display: inline-flex;
        align-items: center;
        color: #71717a;
        height: 28px;
        padding: 0 0.85rem;
        border-radius: 7px;
        font-size: 0.76rem;
        font-weight: 600;
        text-decoration: none;
        border-right: none;
        transition: all 0.15s ease;
        white-space: nowrap;
    }
    .hp-pabrik-btn:hover { background: transparent; color: #18181b; }
    .hp-pabrik-btn.active {
        background: #ffffff;
        color: #18181b;
        font-weight: 700;
        box-shadow: 0 1px 2px rgba(0, 0, 0, 0.08);
    }
    .hp-exec-header .hp-dp-trigger {
        height: 36px;
        border-radius: 10px;
        border-color: #e4e4e7;
        color: #18181b;
        font-weight: 600;
    }
    .hp-kpi-row .macos-kpi-card {
        border-radius: 16px;
        border-color: #e4e4e7;
    }
    .hp-kpi-row .macos-kpi-card.is-hero {
        background: linear-gradient(145deg, #18181b 0%, #27272a 100%);
        border-color: #18181b;
        color: #ffffff;
        box-shadow: 0 8px 20px -10px rgba(24, 24, 27, 0.45);
    }
    .hp-kpi-row .macos-kpi-card.is-hero .kpi-label { color: #a1a1aa; }
    .hp-kpi-row .macos-kpi-card.is-hero .kpi-chip { background: rgba(255, 255, 255, 0.12); color: #f4f4f5; border: none; }
    .hp-kpi-row .macos-kpi-card.is-hero .kpi-value-big { color: #ffffff !important; }
    .hp-kpi-row .macos-kpi-card.is-hero .kpi-sub-text { color: #a1a1aa; }

    /* LAPIS 2: 2 GRAFIK EKSEKUTIF (100% IDENTIK DENGAN HASIL PRODUKSI) */
    .hp-charts-grid {
        display: grid;
        grid-template-columns: minmax(0, 1.55fr) minmax(0, 1fr);
        gap: 1rem;
        margin-bottom: 1.25rem;
    }
    @media (max-width: 1024px) {
        .hp-charts-grid { grid-template-columns: 1fr; }
    }
    .hp-chart-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 1rem 1.15rem;
        display: flex;
        flex-direction: column;
    }
    .hp-chart-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        flex-wrap: wrap;
        margin-bottom: 0.65rem;
    }
    .hp-chart-title {
        font-size: 0.88rem;
        font-weight: 700;
        color: #0f172a;
    }
    .hp-chart-sub {
        font-size: 0.73rem;
        color: #64748b;
        margin-top: 0.1rem;
    }
    .hp-chart-switch {
        display: inline-flex;
        align-items: center;
        background: #f1f5f9;
        border: 1px solid #e2e8f0;
        border-radius: 7px;
        padding: 2px;
        gap: 2px;
    }
    .hp-chart-sw-btn {
        height: 24px;
        padding: 0 0.6rem;
        border: none;
        border-radius: 5px;
        background: transparent;
        color: #475569;
        font-size: 0.72rem;
        font-weight: 600;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 0.32rem;
        transition: all 0.14s ease;
    }
    .hp-chart-sw-btn:hover { color: #0f172a; }
    .hp-chart-sw-btn.active {
        background: #ffffff;
        color: #0f172a;
        font-weight: 700;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.08);
    }
    .hp-sw-dot {
        width: 7px;
        height: 7px;
        border-radius: 9999px;
        flex-shrink: 0;
    }
    .hp-chart-canvas-wrap {
        position: relative;
        height: 215px;
        width: 100%;
    }
    .hp-donut-layout {
        display: flex;
        align-items: center;
        gap: 1.15rem;
        height: 215px;
    }
    .hp-donut-box {
        position: relative;
        width: 158px;
        height: 158px;
        flex-shrink: 0;
    }
    .hp-donut-center {
        position: absolute;
        inset: 0;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        pointer-events: none;
        text-align: center;
        padding: 0 0.5rem;
    }
    .hp-donut-center-val {
        font-size: 0.9rem;
        font-weight: 800;
        color: #0f172a;
        line-height: 1.15;
    }
    .hp-donut-center-lbl {
        font-size: 0.66rem;
        font-weight: 600;
        color: #64748b;
        margin-top: 2px;
    }
    .hp-donut-legend {
        flex: 1;
        min-width: 0;
        display: flex;
        flex-direction: column;
        gap: 0.65rem;
    }
    .hp-donut-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.5rem;
        font-size: 0.76rem;
    }
    .hp-donut-name {
        display: flex;
        align-items: center;
        gap: 0.45rem;
        min-width: 0;
        color: #334155;
        font-weight: 500;
    }
    .hp-donut-name span:last-child {
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .hp-donut-dot {
        width: 8px;
        height: 8px;
        border-radius: 9999px;
        flex-shrink: 0;
    }
    .hp-donut-val {
        font-weight: 700;
        color: #0f172a;
        white-space: nowrap;
        font-variant-numeric: tabular-nums;
    }
    .hp-donut-pct {
        font-weight: 500;
        color: #64748b;
        margin-left: 0.25rem;
        font-size: 0.7rem;
    }
    .hp-chart-empty {
        height: 215px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #94a3b8;
        font-size: 0.82rem;
        background: #f8fafc;
        border-radius: 8px;
        border: 1px dashed #e2e8f0;
        text-align: center;
        padding: 0 1rem;
    }

    .hp-table-section-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        flex-wrap: wrap;
        margin: 0.25rem 0 0.7rem 0;
    }
    .hp-section-title {
        font-size: 0.95rem;
        font-weight: 700;
        color: #0f172a;
        margin: 0;
    }
    .hp-section-sub {
        font-size: 0.775rem;
        color: #64748b;
        margin-top: 2px;
    }
    .hp-filter-bar {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        flex-wrap: wrap;
    }
    .hp-search-wrap {
        position: relative;
        display: inline-flex;
        align-items: center;
    }
    .hp-search-wrap svg {
        position: absolute;
        left: 0.68rem;
        color: #94a3b8;
        pointer-events: none;
    }
    .hp-search-input {
        height: 34px;
        width: 220px;
        border: 1px solid #e4e4e7;
        border-radius: 8px;
        padding: 0 0.75rem 0 2.05rem;
        font-size: 0.8rem;
        color: #18181b;
        background: #ffffff;
        outline: none;
    }
    .hp-search-input:focus { border-color: #0f172a; }
    .hp-select {
        height: 34px;
        border: 1px solid #e4e4e7;
        border-radius: 8px;
        padding: 0 0.7rem;
        font-size: 0.8rem;
        font-weight: 500;
        color: #18181b;
        background: #ffffff;
        cursor: pointer;
        outline: none;
    }
    .hp-select:focus { border-color: #0f172a; }
    .hp-doc-link {
        font-weight: 700;
        color: #0284c7;
        text-decoration: none;
    }
    .hp-doc-link:hover { text-decoration: underline; }
    .hp-table-clean {
        width: 100%;
        border-collapse: collapse;
    }
    .hp-table-clean thead th {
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
    .hp-table-clean thead th.num-col,
    .hp-table-clean tbody td.num-col {
        text-align: right !important;
        font-variant-numeric: tabular-nums;
        white-space: nowrap;
    }
    .hp-table-clean thead th.center-col,
    .hp-table-clean tbody td.center-col {
        text-align: center !important;
    }
    .hp-table-clean tbody td {
        padding: 0.82rem 0.9rem !important;
        vertical-align: middle !important;
        border-bottom: 1px solid #f1f5f9 !important;
        font-size: 0.82rem;
        color: #0f172a;
    }
    .hp-table-clean tbody tr:hover td {
        background: #f8fafc;
    }
    .hp-btn-detail {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 0.36rem 0.78rem;
        border-radius: 8px;
        border: 1px solid #0f172a;
        background: #0f172a;
        color: #ffffff;
        font-size: 0.75rem;
        font-weight: 700;
        text-decoration: none;
        transition: background 0.15s ease;
        white-space: nowrap;
    }
    .hp-btn-detail:hover { background: #1e293b; color: #ffffff; }
    .hp-badge {
        display: inline-flex;
        align-items: center;
        padding: 0.18rem 0.52rem;
        border-radius: 6px;
        font-size: 0.7rem;
        font-weight: 700;
        white-space: nowrap;
    }
    .hp-badge.verified { background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; }
    .hp-badge.waiting { background: #f8fafc; color: #475569; border: 1px solid #cbd5e1; }
    .hp-badge.warn { background: #fffbeb; color: #b45309; border: 1px solid #fde68a; }
    .hp-badge.revisi { background: #fef2f2; color: #b91c1c; border: 1px solid #fecaca; }

    /* Pagination Footer */
    .hp-pagination-bar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        flex-wrap: wrap;
        padding: 0.7rem 1rem;
        border-top: 1px solid #e2e8f0;
        background: #fcfcfd;
    }
    .hp-page-info {
        display: flex;
        align-items: center;
        gap: 0.65rem;
        font-size: 0.78rem;
        color: #64748b;
    }
    .hp-page-info strong { color: #0f172a; font-weight: 700; }
    .hp-page-size {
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
    .hp-page-controls {
        display: inline-flex;
        align-items: center;
        gap: 0.25rem;
    }
    .hp-pg-btn {
        min-width: 30px;
        height: 30px;
        padding: 0 0.5rem;
        border: 1px solid #e2e8f0;
        border-radius: 7px;
        background: #ffffff;
        color: #334155;
        font-size: 0.76rem;
        font-weight: 600;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }
    .hp-pg-btn:hover { border-color: #cbd5e1; background: #f1f5f9; color: #0f172a; }
    .hp-pg-btn.active { background: #0f172a; border-color: #0f172a; color: #ffffff; font-weight: 700; }
    .hp-pg-btn.disabled { opacity: 0.42; pointer-events: none; }

    /* 2-Panel ERP Date Range Picker (Identik dengan Hasil Produksi) */
    .hp-dp-wrap { position: relative; display: inline-flex; }
    .hp-dp-trigger {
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
        transition: all 0.15s ease;
    }
    .hp-dp-trigger:hover { border-color: #9ca3af; background: #f8fafc; }
    .hp-dp-trigger.is-active { border-color: #0f172a; background: #ffffff; color: #0f172a; font-weight: 600; }
    .hp-dp-popover {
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
    .hp-dp-popover *, .hp-dp-popover *::before, .hp-dp-popover *::after { box-sizing: border-box; }
    .hp-dp-popover.open { display: block; }
    .hp-dp-body { display: flex; min-height: 256px; }
    .hp-dp-sidebar {
        width: 148px;
        flex-shrink: 0;
        background: #f8fafc;
        border-right: 1px solid #e2e8f0;
        padding: 0.65rem 0.5rem;
        display: flex;
        flex-direction: column;
        gap: 2px;
    }
    .hp-dp-preset {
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
    }
    .hp-dp-preset:hover { background: #e2e8f0; color: #0f172a; }
    .hp-dp-preset.active { background: #0f172a; color: #ffffff; font-weight: 600; }
    .hp-dp-calendar { flex: 1; padding: 0.75rem 0.9rem; display: flex; flex-direction: column; }
    .hp-dp-cal-head { display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.65rem; }
    .hp-dp-cal-title {
        font-size: 0.84rem;
        font-weight: 700;
        color: #0f172a;
        background: transparent;
        border: none;
        border-radius: 6px;
        padding: 0.22rem 0.55rem;
        cursor: pointer;
    }
    .hp-dp-cal-title:hover { background: #f1f5f9; }
    .hp-dp-nav-btn {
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
    }
    .hp-dp-nav-btn:hover { background: #f1f5f9; border-color: #cbd5e1; color: #0f172a; }
    .hp-dp-weekdays { display: grid; grid-template-columns: repeat(7, 1fr); margin-bottom: 0.25rem; }
    .hp-dp-weekdays span { text-align: center; font-size: 0.68rem; font-weight: 700; color: #94a3b8; padding: 0.2rem 0; }
    .hp-dp-days { display: grid; grid-template-columns: repeat(7, 1fr); row-gap: 2px; }
    .hp-dp-grid-12 { display: grid; grid-template-columns: repeat(3, 1fr); gap: 0.4rem; padding-top: 0.35rem; }
    .hp-dp-cell-lg {
        height: 40px;
        border: none;
        border-radius: 8px;
        background: transparent;
        color: #1e293b;
        font-size: 0.8rem;
        font-weight: 600;
        cursor: pointer;
    }
    .hp-dp-cell-lg:hover { background: #f1f5f9; color: #0f172a; }
    .hp-dp-cell-lg.is-current { background: #0f172a; color: #ffffff; font-weight: 700; }
    .hp-dp-day {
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
    }
    .hp-dp-day:hover { background: #f1f5f9; color: #0f172a; }
    .hp-dp-day.is-outside { color: #cbd5e1; }
    .hp-dp-day.is-today { font-weight: 800; box-shadow: inset 0 0 0 1px #94a3b8; }
    .hp-dp-day.in-range { background: #f1f5f9; color: #0f172a; border-radius: 0; }
    .hp-dp-day.is-start, .hp-dp-day.is-end { background: #0f172a !important; color: #ffffff !important; font-weight: 700; box-shadow: none; }
    .hp-dp-day.is-start { border-radius: 6px 0 0 6px; }
    .hp-dp-day.is-end { border-radius: 0 6px 6px 0; }
    .hp-dp-day.is-start.is-end { border-radius: 6px; }
    .hp-dp-footer {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 0.6rem 0.9rem;
        border-top: 1px solid #e2e8f0;
        background: #ffffff;
        gap: 0.5rem;
    }
    .hp-dp-summary { font-size: 0.74rem; color: #475569; font-weight: 600; }
</style>

@php
    // Nama perusahaan diambil dari Master Perusahaan. Nilai filter HPP tetap MFI / BMB.
    $opsiPerusahaan = \Illuminate\Support\Facades\DB::table('mst_gudang')
        ->where('deleted_st', false)
        ->where('active_st', true)
        ->whereIn('tipe_gudang_cd', ['Pusat', 'Cabang', 'Anak Perusahaan'])
        ->orderByDesc('gudang_id') // entitas tertua menang bila kodenya sekelompok
        ->get(['gudang_cd', 'gudang_nm'])
        ->mapWithKeys(function ($g) {
            $cd = strtoupper((string) $g->gudang_cd);
            $key = str_contains($cd, 'BMB') ? 'BMB' : (str_contains($cd, 'MFI') ? 'MFI' : null);
            return $key ? [$key => $g->gudang_nm] : [];
        });
    $pabrikLabel = $opsiPerusahaan[$pabrik] ?? ($pabrik === 'BMB' ? 'CV Bahtera Mandiri Bersama' : 'PT Mirasa Food Industry');
    $periodText = match ($preset) {
        'ALL'        => 'Semua Tanggal',
        'TODAY'      => 'Hari Ini',
        '7D'         => '7 Hari Terakhir',
        '30D'        => '30 Hari Terakhir',
        'MONTH'      => 'Bulan Ini',
        'LAST_MONTH' => 'Bulan Lalu',
        default      => ($dateFrom && $dateTo)
            ? \Carbon\Carbon::parse($dateFrom)->translatedFormat('d M') . ' – ' . \Carbon\Carbon::parse($dateTo)->translatedFormat('d M Y')
            : 'Semua Tanggal',
    };
    $isKupasMode = $kpi['rendemen_mode'] === 'KUPAS';
    $rendVal = $isKupasMode ? $kpi['avg_rendemen_kupas'] : $kpi['avg_rendemen_kulit'];
    $rendChipClass = 'neutral';
    $rendChipText = 'Standar';
    if ($rendVal > 0) {
        if ($isKupasMode) {
            $rendChipClass = $rendVal >= 44.0 ? 'green' : ($rendVal >= 40.0 ? 'amber' : 'red');
            $rendChipText = $rendVal >= 44.0 ? 'Optimal' : ($rendVal >= 40.0 ? 'Waspada' : 'Di Bawah Std');
        } else {
            $rendChipClass = $rendVal >= 33.0 ? 'green' : ($rendVal >= 30.0 ? 'amber' : 'red');
            $rendChipText = $rendVal >= 33.0 ? 'Optimal' : ($rendVal >= 30.0 ? 'Waspada' : 'Di Bawah Std');
        }
    }
@endphp

<div class="macos-dashboard-container">

    {{-- 1. OPEN-CANVAS EXECUTIVE HEADER (SELARAS LAPORAN PENJUALAN PORTAL ATASAN) --}}
    <div class="hp-exec-header">
        <div class="hp-exec-header-top">
            <div class="hp-header-left">
                <div class="hp-kicker">
                    <span class="hp-kicker-dot"></span>
                    <span>Monitoring &amp; Audit &bull; {{ $pabrikLabel }}</span>
                </div>
                <div class="hp-title-row">
                    <h1 class="hp-title">Laporan HPP Terpadu</h1>
                    <span class="hp-period-pill">{{ $periodText }}</span>
                </div>
            </div>

            <div class="hp-controls-right">
                {{-- Dropdown Perusahaan (nama dari Master Perusahaan) --}}
                <select aria-label="Pilih Perusahaan" class="hp-select" style="height: 36px; border-radius: 10px; font-weight: 700;"
                        onchange="window.location.href = this.value">
                    @foreach ($opsiPerusahaan as $kode => $nama)
                        <option value="{{ route('gudang.po.approval_center.hpp', array_merge(request()->except('page'), ['pabrik' => $kode])) }}"
                                {{ $pabrik === $kode ? 'selected' : '' }}>
                            {{ $nama }} ({{ $kode }})
                        </option>
                    @endforeach
                </select>

                {{-- Form Filter Tanggal 2-Panel (Identik dengan Hasil Produksi) --}}
                <form id="hppDateForm" method="GET" action="{{ route('gudang.po.approval_center.hpp') }}" style="margin: 0;">
                    <input type="hidden" name="pabrik" value="{{ $pabrik }}">
                    <input type="hidden" name="lini" value="{{ $lini }}">
                    <input type="hidden" name="status" value="{{ $status }}">
                    <input type="hidden" name="per_page" value="{{ $perPage }}">
                    <input type="hidden" name="preset" id="hppPresetInput" value="{{ $preset }}">
                    <input type="hidden" name="date_from" id="hppDateFromInput" value="{{ $dateFrom }}">
                    <input type="hidden" name="date_to" id="hppDateToInput" value="{{ $dateTo }}">

                    <div class="hp-dp-wrap" id="hppDpWrap">
                        <button type="button" id="hppDpTrigger" class="hp-dp-trigger {{ $preset !== 'ALL' ? 'is-active' : '' }}" onclick="toggleHppDp(event)">
                            <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                                <line x1="16" y1="2" x2="16" y2="6"></line>
                                <line x1="8" y1="2" x2="8" y2="6"></line>
                                <line x1="3" y1="10" x2="21" y2="10"></line>
                            </svg>
                            <span>{{ $periodText }}</span>
                        </button>

                        <div id="hppDpPopover" class="hp-dp-popover" onclick="event.stopPropagation()">
                            <div class="hp-dp-body">
                                <div class="hp-dp-sidebar">
                                    <button type="button" class="hp-dp-preset {{ $preset === 'ALL' ? 'active' : '' }}" onclick="applyHppPreset('ALL')">Semua Tanggal</button>
                                    <button type="button" class="hp-dp-preset {{ $preset === 'TODAY' ? 'active' : '' }}" onclick="applyHppPreset('TODAY')">Hari Ini</button>
                                    <button type="button" class="hp-dp-preset {{ $preset === '7D' ? 'active' : '' }}" onclick="applyHppPreset('7D')">7 Hari Terakhir</button>
                                    <button type="button" class="hp-dp-preset {{ $preset === '30D' ? 'active' : '' }}" onclick="applyHppPreset('30D')">30 Hari Terakhir</button>
                                    <button type="button" class="hp-dp-preset {{ $preset === 'MONTH' ? 'active' : '' }}" onclick="applyHppPreset('MONTH')">Bulan Ini</button>
                                    <button type="button" class="hp-dp-preset {{ $preset === 'LAST_MONTH' ? 'active' : '' }}" onclick="applyHppPreset('LAST_MONTH')">Bulan Lalu</button>
                                </div>
                                <div class="hp-dp-calendar">
                                    <div class="hp-dp-cal-head">
                                        <button type="button" class="hp-dp-nav-btn" onclick="shiftHppCalNav(-1)" title="Sebelumnya">&lsaquo;</button>
                                        <button type="button" id="hppCalTitle" class="hp-dp-cal-title" onclick="cycleHppCalView()" title="Klik untuk pilih bulan / tahun">-</button>
                                        <button type="button" class="hp-dp-nav-btn" onclick="shiftHppCalNav(1)" title="Berikutnya">&rsaquo;</button>
                                    </div>
                                    <div id="hppCalWeekdays" class="hp-dp-weekdays">
                                        <span>Min</span><span>Sen</span><span>Sel</span><span>Rab</span><span>Kam</span><span>Jum</span><span>Sab</span>
                                    </div>
                                    <div id="hppCalDays" class="hp-dp-days"></div>
                                </div>
                            </div>
                            <div class="hp-dp-footer">
                                <span id="hppDpSummary" class="hp-dp-summary">{{ $periodText }}</span>
                                <div style="display: flex; align-items: center; gap: 0.45rem;">
                                    <button type="button" onclick="applyHppPreset('MONTH')" style="background: none; border: none; color: #64748b; font-size: 0.76rem; font-weight: 600; cursor: pointer; padding: 0.25rem 0.4rem;">Bulan Ini</button>
                                    <button type="button" onclick="commitHppDate()" style="padding: 0.36rem 0.85rem; border-radius: 6px; border: 1px solid #0f172a; background: #0f172a; color: #ffffff; font-size: 0.76rem; font-weight: 700; cursor: pointer;">Terapkan</button>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- 2. 4 KARTU KPI STANDAR PORTAL PIMPINAN (.macos-kpi-card) --}}
    <div class="hp-kpi-row">
        <div class="macos-kpi-card">
            <div class="kpi-top-row">
                <span class="kpi-label">Biaya Pengolahan (WIP)</span>
                <span class="kpi-chip neutral">{{ $pabrik }}</span>
            </div>
            <div class="kpi-value-big" style="color: #0f172a;">
                Rp {{ number_format($kpi['total_biaya_dapur'], 0, ',', '.') }}
            </div>
            <div class="kpi-sub-text">
                <span>
                    Output {{ number_format($kpi['total_wip_kg'], 2, ',', '.') }} kg
                    @if($kpi['avg_hpp_kg'] > 0)
                        &bull; Rp {{ number_format($kpi['avg_hpp_kg'], 0, ',', '.') }}/kg
                    @endif
                </span>
            </div>
        </div>

        <div class="macos-kpi-card">
            <div class="kpi-top-row">
                <span class="kpi-label">Tambahan Biaya Kemas</span>
                <span class="kpi-chip neutral">FG</span>
            </div>
            <div class="kpi-value-big" style="color: #0f172a;">
                Rp {{ number_format($kpi['total_tambahan_kemas'], 0, ',', '.') }}
            </div>
            <div class="kpi-sub-text">
                <span>Bahan kemasan &amp; upah packing (di luar WIP)</span>
            </div>
        </div>

        <div class="macos-kpi-card">
            <div class="kpi-top-row">
                <span class="kpi-label">Total HPP Barang Jadi</span>
                <span class="kpi-chip neutral">{{ number_format($kpi['total_karton'], 0, ',', '.') }} Ktn</span>
            </div>
            <div class="kpi-value-big" style="color: #0f172a;">
                Rp {{ number_format($kpi['total_hpp_fg'], 0, ',', '.') }}
            </div>
            <div class="kpi-sub-text">
                <span>
                    {{ number_format($kpi['total_pcs'], 0, ',', '.') }} Pcs
                    @if($kpi['total_sisa_wip_nilai'] > 0)
                        &bull; Sisa WIP: Rp {{ number_format($kpi['total_sisa_wip_nilai'], 0, ',', '.') }}
                    @endif
                </span>
            </div>
        </div>

        <div class="macos-kpi-card">
            <div class="kpi-top-row">
                <span class="kpi-label">Rata-rata Rendemen</span>
            </div>
            <div class="kpi-value-big" style="color: #0f172a;">
                @if($rendVal > 0)
                    {{ number_format($rendVal, 2, ',', '.') }}<span style="font-size: 1rem; font-weight: 600; color: #71717a;">%</span>
                @else
                    -
                @endif
            </div>
            <div class="kpi-sub-text">
                <span>
                    @if($rendVal > 0)
                        @if($isKupasMode)
                            Singkong Kupas &bull; Setara kulit: {{ number_format($kpi['avg_rendemen_kulit'], 2, ',', '.') }}%
                        @else
                            Singkong Kulit (Target &ge; 33%)
                        @endif
                    @else
                        Belum ada dokumen final periode ini
                    @endif
                </span>
            </div>
        </div>
    </div>

    {{-- 2B. LAPIS 2: 2 GRAFIK EKSEKUTIF HPP (SERAGAM 100% DENGAN HASIL PRODUKSI) --}}
    @php
        $trendCount = count($hppTrendChart['labels'] ?? []);
        $maxHppKg = $trendCount > 0 ? max($hppTrendChart['hpp_kg']) : 0;
        $maxHppIdx = $trendCount > 0 ? array_search($maxHppKg, $hppTrendChart['hpp_kg'], true) : false;
        $maxHppLbl = ($maxHppIdx !== false && isset($hppTrendChart['labels'][$maxHppIdx])) ? $hppTrendChart['labels'][$maxHppIdx] : '-';

        $costCount = count($hppCostChart['labels'] ?? []);
        $costTotal = (float) ($hppCostChart['total'] ?? 0);
        if ($costTotal >= 1000000000) {
            $costCenterTxt = 'Rp ' . number_format($costTotal / 1000000000, 2, ',', '.') . ' M';
        } elseif ($costTotal >= 1000000) {
            $costCenterTxt = 'Rp ' . number_format($costTotal / 1000000, 2, ',', '.') . ' Jt';
        } elseif ($costTotal >= 1000) {
            $costCenterTxt = 'Rp ' . number_format($costTotal / 1000, 0, ',', '.') . ' Rb';
        } else {
            $costCenterTxt = 'Rp ' . number_format($costTotal, 0, ',', '.');
        }
    @endphp
    <div class="hp-charts-grid">
        {{-- Grafik Kiri: Tren HPP/Kg & Total Biaya --}}
        <div class="hp-chart-card">
            <div class="hp-chart-head">
                <div>
                    <div class="hp-chart-title">
                        Tren HPP/Kg &amp; Biaya Pengolahan
                        <span style="font-size: 0.7rem; font-weight: 600; color: #64748b; background: #f1f5f9; padding: 0.12rem 0.45rem; border-radius: 5px; margin-left: 0.35rem; vertical-align: middle;">{{ $hppTrendChart['mode_badge'] }}</span>
                    </div>
                    <div class="hp-chart-sub">
                        @if ($trendCount > 0)
                            Rata-rata <strong>Rp {{ number_format($kpi['avg_hpp_kg'], 0, ',', '.') }}/kg</strong> ({{ $hppTrendChart['final_docs'] }} dok final) &bull; Tertinggi <strong>Rp {{ number_format($maxHppKg, 0, ',', '.') }}/kg</strong> ({{ $maxHppLbl }})
                        @else
                            Hanya menghitung dokumen berstatus HPP Final &bull; {{ $pabrik }}
                        @endif
                    </div>
                </div>
                @if ($trendCount > 0)
                    <div class="hp-chart-switch" id="hppTrendSwitch">
                        <button type="button" class="hp-chart-sw-btn active" onclick="setHppTrendMode('ALL', this)">Semua</button>
                        <button type="button" class="hp-chart-sw-btn" onclick="setHppTrendMode('HPP', this)">
                            <span class="hp-sw-dot" style="background: #2b5b84;"></span>HPP/Kg
                        </button>
                        <button type="button" class="hp-chart-sw-btn" onclick="setHppTrendMode('BIAYA', this)">
                            <span class="hp-sw-dot" style="background: #b8864b;"></span>Total Biaya
                        </button>
                    </div>
                @endif
            </div>
            @if ($trendCount > 0)
                <div class="hp-chart-canvas-wrap"><canvas id="hppChartTrend"></canvas></div>
            @else
                <div class="hp-chart-empty">Belum ada dokumen HPP final pada periode ini untuk ditampilkan pada grafik tren.</div>
            @endif
        </div>

        {{-- Grafik Kanan: Komposisi Struktur Biaya HPP --}}
        <div class="hp-chart-card">
            <div class="hp-chart-head">
                <div>
                    <div class="hp-chart-title">Komposisi Struktur Biaya HPP</div>
                    <div class="hp-chart-sub">
                        {{ $hppTrendChart['final_docs'] > 0 ? ($hppTrendChart['final_docs'] . ' dokumen HPP final • ' . $pabrik) : ('Proporsi 4 komponen utama • ' . $pabrik) }}
                    </div>
                </div>
            </div>
            @if ($costCount > 0 && $costTotal > 0)
                <div class="hp-donut-layout">
                    <div class="hp-donut-box">
                        <canvas id="hppChartCost"></canvas>
                        <div class="hp-donut-center">
                            <div class="hp-donut-center-val">{{ $costCenterTxt }}</div>
                            <div class="hp-donut-center-lbl">Total Biaya</div>
                        </div>
                    </div>
                    <div class="hp-donut-legend">
                        @foreach ($hppCostChart['labels'] as $cIdx => $cLbl)
                            @php
                                $cVal = (float) ($hppCostChart['values'][$cIdx] ?? 0);
                                $cPct = $costTotal > 0 ? round(($cVal / $costTotal) * 100, 1) : 0;
                                $cCol = $hppCostChart['colors'][$cIdx] ?? '#2b5b84';
                            @endphp
                            <div class="hp-donut-row" title="{{ $cLbl }}">
                                <div class="hp-donut-name">
                                    <span class="hp-donut-dot" style="background: {{ $cCol }};"></span>
                                    <span>{{ $cLbl }}</span>
                                </div>
                                <div class="hp-donut-val">
                                    Rp {{ number_format($cVal, 0, ',', '.') }}<span class="hp-donut-pct">({{ number_format($cPct, 1, ',', '.') }}%)</span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @else
                <div class="hp-chart-empty">Belum ada komposisi biaya HPP final pada periode ini.</div>
            @endif
        </div>
    </div>

    {{-- 3. TABEL REKAPITULASI HPP TERPADU (100% IDENTIK DENGAN HASIL PRODUKSI) --}}
    <div class="macos-content-section">
        <div class="your-file-toolbar" style="margin-bottom: 0.85rem;">
            <div>
                <div style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                    <div style="font-size: 0.95rem; font-weight: 700; color: #0f172a;">Rekapitulasi HPP Terpadu</div>
                    @if (($reworkCount ?? 0) > 0)
                        <a href="{{ route('gudang.po.approval_center.hasil_produksi', ['pabrik' => $pabrik, 'tab' => 'rework']) }}"
                           style="display: inline-flex; align-items: center; gap: 0.3rem; padding: 2px 8px; border-radius: 9999px; font-size: 0.7rem; font-weight: 700; background: #fffbeb; color: #b45309; border: 1px solid #fde68a; text-decoration: none;"
                           title="Lihat aktivitas sortir ulang KW 2 terpisah dari HPP masak dapur">
                            {{ $reworkCount }} Dok Sortir Ulang (KW 2) &rarr;
                        </a>
                    @endif
                </div>
            </div>

            <form method="GET" action="{{ route('gudang.po.approval_center.hpp') }}" class="file-toolbar-right-actions" style="margin: 0;">
                <input type="hidden" name="pabrik" value="{{ $pabrik }}">
                <input type="hidden" name="preset" value="{{ $preset }}">
                <input type="hidden" name="date_from" value="{{ $dateFrom }}">
                <input type="hidden" name="date_to" value="{{ $dateTo }}">
                <input type="hidden" name="per_page" value="{{ $perPage }}">

                <div class="hp-search-wrap">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    <input type="text" name="q" value="{{ $search ?? '' }}" class="hp-search-input" placeholder="Cari dokumen, lini, batch...">
                </div>

                <select name="lini" class="hp-select" onchange="this.form.submit()">
                    <option value="ALL" {{ $lini === 'ALL' ? 'selected' : '' }}>Semua Lini</option>
                    <option value="MANUAL" {{ $lini === 'MANUAL' ? 'selected' : '' }}>Manual</option>
                    <option value="IFM" {{ $lini === 'IFM' ? 'selected' : '' }}>IFM</option>
                </select>

                <select name="status" class="hp-select" onchange="this.form.submit()">
                    <option value="ALL" {{ $status === 'ALL' ? 'selected' : '' }}>Semua Status</option>
                    <option value="FINAL" {{ $status === 'FINAL' ? 'selected' : '' }}>HPP Final</option>
                    <option value="PENDING" {{ $status === 'PENDING' ? 'selected' : '' }}>Belum Final</option>
                </select>
            </form>
        </div>

        <div class="file-table-container" style="overflow-x: auto; border: 1px solid #e2e8f0; border-radius: 12px; background: #ffffff;">
            <table class="macos-file-table hp-table-clean">
                <thead>
                    <tr>
                        <th>Tanggal &amp; Shift</th>
                        <th>No. Dokumen</th>
                        <th>Lini &amp; Bahan Baku</th>
                        <th class="num-col">Output WIP &amp; Rendemen</th>
                        <th class="num-col">Biaya Dapur &amp; HPP/Kg</th>
                        <th>Realisasi Kemas (FG)</th>
                        <th class="num-col">Total HPP FG</th>
                        <th class="center-col">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($rows as $row)
                        @php
                            $rVal = $row['rendemen_display'];
                        @endphp
                        <tr>
                            <td style="white-space: nowrap;">
                                <div style="font-weight: 600; color: #0f172a;">{{ $row['tgl_slash'] }}</div>
                                <div style="font-size: 0.72rem; color: #64748b;">Shift {{ $row['shift_cd'] }}</div>
                            </td>
                            <td style="white-space: nowrap;">
                                <div style="display: flex; align-items: center; gap: 0.35rem; flex-wrap: wrap;">
                                    <a href="{{ route('gudang.po.approval_center.hpp_show', $row['produksi_id']) }}" class="hp-doc-link">{{ $row['produksi_no'] }}</a>
                                    @if($row['revisi_count'] > 0)
                                        <span class="hp-badge warn">{{ $row['revisi_count'] }} Revisi</span>
                                    @endif
                                </div>
                                <div style="font-size: 0.72rem; color: #64748b;">Batch: {{ $row['batch_wip_no'] }}</div>
                            </td>
                            <td>
                                <div style="font-weight: 600; color: #0f172a;">{{ $row['lini_label'] }}</div>
                                <div style="font-size: 0.73rem; color: #64748b;">
                                    {{ number_format($row['singkong_qty'], 0, ',', '.') }} Kg {{ $row['singkong_tipe'] === 'KUPAS' ? 'Singkong Kupas' : ($row['singkong_tipe'] === 'CAMPUR' ? 'Kulit & Kupas' : 'Singkong Kulit') }}
                                </div>
                            </td>
                            <td class="num-col">
                                <div style="font-weight: 700; color: #0f172a;">{{ number_format($row['total_wip_qty'], 2, ',', '.') }} Kg</div>
                                <div style="font-size: 0.7rem; color: #94a3b8;">Rendemen {{ number_format($rVal, 2, ',', '.') }}%</div>
                                @if (($row['kw2_kg'] ?? 0) > 0)
                                    <div style="margin-top: 2px;">
                                        <span style="display: inline-block; padding: 1px 6px; border-radius: 5px; font-size: 0.67rem; font-weight: 700; background: #fffbeb; color: #b45309; border: 1px solid #fde68a;">
                                            KW 2: {{ number_format($row['kw2_kg'], 2, ',', '.') }} Kg
                                        </span>
                                    </div>
                                @endif
                            </td>
                            <td class="num-col">
                                @if($row['is_hpp_final'])
                                    <div style="font-weight: 700; color: #0f172a;">Rp {{ number_format($row['biaya_dapur'], 0, ',', '.') }}</div>
                                    <div style="font-size: 0.7rem; color: #94a3b8;">
                                        Rp {{ number_format($row['hpp_per_kg'], 0, ',', '.') }}/kg
                                    </div>
                                @else
                                    <span class="hp-badge waiting">Menunggu</span>
                                @endif
                            </td>
                            <td>
                                @if($row['pack_count'] > 0)
                                    <div style="display: flex; align-items: center; gap: 0.35rem; flex-wrap: wrap;">
                                        <span class="hp-badge verified">&#10003; {{ number_format($row['pack_karton'], 0, ',', '.') }} Ktn</span>
                                        <span style="font-size: 0.7rem; color: #64748b;">({{ $row['pack_count'] }} Dok)</span>
                                    </div>
                                    <div style="font-size: 0.7rem; color: #64748b; margin-top: 2px;">
                                        +Kemas: <strong style="color: #334155;">Rp {{ number_format($row['pack_tambahan_kemas'], 0, ',', '.') }}</strong>
                                    </div>
                                @else
                                    <span class="hp-badge waiting">Belum Dikemas</span>
                                @endif
                            </td>
                            <td class="num-col">
                                @if($row['pack_count'] > 0)
                                    <div style="font-weight: 700; color: #0f172a;">Rp {{ number_format($row['pack_total_hpp_fg'], 0, ',', '.') }}</div>
                                    @if($row['sisa_wip_nilai'] > 0)
                                        <div style="font-size: 0.7rem; color: #94a3b8;">Sisa WIP: Rp {{ number_format($row['sisa_wip_nilai'], 0, ',', '.') }}</div>
                                    @endif
                                @else
                                    <span style="color: #94a3b8;">-</span>
                                @endif
                            </td>
                            <td class="center-col" style="white-space: nowrap;">
                                <a href="{{ route('gudang.po.approval_center.hpp_show', $row['produksi_id']) }}" class="hp-btn-detail">Detail</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" style="text-align: center; padding: 1.75rem; color: #64748b;">
                                Belum ada data HPP terpadu untuk {{ $pabrikLabel }} pada periode {{ $periodText }}.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

            {{-- PAGINASI STANDAR PORTAL PIMPINAN --}}
            @if($rows->total() > 0)
                <div class="hp-pagination-bar">
                    <div class="hp-page-info">
                        <span>Menampilkan <strong>{{ $rows->firstItem() }}&ndash;{{ $rows->lastItem() }}</strong> dari <strong>{{ $rows->total() }}</strong> dokumen</span>
                        <form method="GET" action="{{ route('gudang.po.approval_center.hpp') }}" style="display: inline-flex; align-items: center; gap: 0.35rem; margin: 0;">
                            <input type="hidden" name="pabrik" value="{{ $pabrik }}">
                            <input type="hidden" name="preset" value="{{ $preset }}">
                            <input type="hidden" name="date_from" value="{{ $dateFrom }}">
                            <input type="hidden" name="date_to" value="{{ $dateTo }}">
                            <input type="hidden" name="lini" value="{{ $lini }}">
                            <input type="hidden" name="status" value="{{ $status }}">
                            @if(!empty($search))
                                <input type="hidden" name="q" value="{{ $search }}">
                            @endif
                            <span>Baris:</span>
                            <select name="per_page" class="hp-page-size" onchange="this.form.submit()">
                                @foreach([10, 25, 50] as $pp)
                                    <option value="{{ $pp }}" {{ $perPage === $pp ? 'selected' : '' }}>{{ $pp }}</option>
                                @endforeach
                            </select>
                        </form>
                    </div>

                    <div class="hp-page-controls">
                        <a href="{{ $rows->previousPageUrl() ?: '#' }}" class="hp-pg-btn {{ $rows->onFirstPage() ? 'disabled' : '' }}">&lsaquo;</a>
                        @for($p = 1; $p <= $rows->lastPage(); $p++)
                            <a href="{{ $rows->url($p) }}" class="hp-pg-btn {{ $p === $rows->currentPage() ? 'active' : '' }}">{{ $p }}</a>
                        @endfor
                        <a href="{{ $rows->nextPageUrl() ?: '#' }}" class="hp-pg-btn {{ !$rows->hasMorePages() ? 'disabled' : '' }}">&rsaquo;</a>
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>
<script>
(function () {
    const MONTH_FULL_ID = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
    const MONTH_SHORT_ID = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];

    let hppCalYear = new Date().getFullYear();
    let hppCalMonth = new Date().getMonth();
    let hppCalView = 'DAYS';
    let hppDraftFrom = @json($dateFrom);
    let hppDraftTo = @json($dateTo);
    let hppDraftPreset = @json($preset);

    function fmtIso(d) {
        return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
    }
    function fmtPretty(iso, withYear = true) {
        if (!iso || iso.length < 10) return '';
        const [y, m, d] = iso.split('-');
        const mTxt = MONTH_SHORT_ID[parseInt(m, 10) - 1] || m;
        return withYear ? `${d} ${mTxt} ${y}` : `${d} ${mTxt}`;
    }
    function updateHppSummary() {
        const el = document.getElementById('hppDpSummary');
        if (!el) return;
        if (!hppDraftFrom && !hppDraftTo) el.textContent = 'Semua periode';
        else if (hppDraftFrom && (!hppDraftTo || hppDraftFrom === hppDraftTo)) el.textContent = fmtPretty(hppDraftFrom, true);
        else {
            const sameY = hppDraftFrom.slice(0, 4) === hppDraftTo.slice(0, 4);
            el.textContent = `${fmtPretty(hppDraftFrom, !sameY)} – ${fmtPretty(hppDraftTo, true)}`;
        }
    }
    function renderHppCal() {
        const titleEl = document.getElementById('hppCalTitle');
        const wkEl = document.getElementById('hppCalWeekdays');
        const daysEl = document.getElementById('hppCalDays');
        if (!daysEl) return;

        if (hppCalView === 'MONTHS') {
            if (titleEl) titleEl.textContent = `${hppCalYear}`;
            if (wkEl) wkEl.style.display = 'none';
            daysEl.className = 'hp-dp-grid-12';
            daysEl.innerHTML = MONTH_SHORT_ID.map((m, i) =>
                `<button type="button" class="hp-dp-cell-lg ${i === hppCalMonth ? 'is-current' : ''}" onclick="selectHppCalMonth(${i})">${m}</button>`
            ).join('');
            updateHppSummary();
            return;
        }
        if (hppCalView === 'YEARS') {
            const sY = Math.floor(hppCalYear / 12) * 12;
            if (titleEl) titleEl.textContent = `${sY} – ${sY + 11}`;
            if (wkEl) wkEl.style.display = 'none';
            daysEl.className = 'hp-dp-grid-12';
            let h = '';
            for (let y = sY; y <= sY + 11; y++) {
                h += `<button type="button" class="hp-dp-cell-lg ${y === hppCalYear ? 'is-current' : ''}" onclick="selectHppCalYear(${y})">${y}</button>`;
            }
            daysEl.innerHTML = h;
            updateHppSummary();
            return;
        }
        if (titleEl) titleEl.textContent = `${MONTH_FULL_ID[hppCalMonth]} ${hppCalYear}`;
        if (wkEl) wkEl.style.display = 'grid';
        daysEl.className = 'hp-dp-days';

        const todayIso = fmtIso(new Date());
        const firstDow = new Date(hppCalYear, hppCalMonth, 1).getDay();
        const daysInMonth = new Date(hppCalYear, hppCalMonth + 1, 0).getDate();
        const prevDays = new Date(hppCalYear, hppCalMonth, 0).getDate();
        const effTo = hppDraftTo || hppDraftFrom;

        const cell = (iso, num, outside) => {
            const c = ['hp-dp-day'];
            if (outside) c.push('is-outside');
            if (iso === todayIso) c.push('is-today');
            if (hppDraftFrom && effTo) {
                if (iso === hppDraftFrom) c.push('is-start');
                if (iso === effTo) c.push('is-end');
                if (iso > hppDraftFrom && iso < effTo) c.push('in-range');
            }
            return `<button type="button" class="${c.join(' ')}" onclick="pickHppDay('${iso}')">${num}</button>`;
        };
        let html = '';
        for (let i = firstDow - 1; i >= 0; i--) {
            const d = prevDays - i;
            html += cell(fmtIso(new Date(hppCalYear, hppCalMonth - 1, d)), d, true);
        }
        for (let d = 1; d <= daysInMonth; d++) {
            html += cell(fmtIso(new Date(hppCalYear, hppCalMonth, d)), d, false);
        }
        const trailing = (7 - ((firstDow + daysInMonth) % 7)) % 7;
        for (let d = 1; d <= trailing; d++) {
            html += cell(fmtIso(new Date(hppCalYear, hppCalMonth + 1, d)), d, true);
        }
        daysEl.innerHTML = html;
        updateHppSummary();
    }

    window.toggleHppDp = function (e) {
        if (e) e.stopPropagation();
        const pop = document.getElementById('hppDpPopover');
        if (!pop) return;
        if (!pop.classList.contains('open')) {
            hppCalView = 'DAYS';
            const focus = hppDraftTo || hppDraftFrom;
            if (focus && focus.length >= 10) {
                hppCalYear = parseInt(focus.slice(0, 4), 10);
                hppCalMonth = parseInt(focus.slice(5, 7), 10) - 1;
            } else {
                const n = new Date();
                hppCalYear = n.getFullYear();
                hppCalMonth = n.getMonth();
            }
            renderHppCal();
        }
        pop.classList.toggle('open');
    };
    window.cycleHppCalView = function () { hppCalView = hppCalView === 'DAYS' ? 'MONTHS' : (hppCalView === 'MONTHS' ? 'YEARS' : 'DAYS'); renderHppCal(); };
    window.selectHppCalMonth = function (m) { hppCalMonth = m; hppCalView = 'DAYS'; renderHppCal(); };
    window.selectHppCalYear = function (y) { hppCalYear = y; hppCalView = 'MONTHS'; renderHppCal(); };
    window.shiftHppCalNav = function (delta) {
        if (hppCalView === 'MONTHS') hppCalYear += delta;
        else if (hppCalView === 'YEARS') hppCalYear += delta * 12;
        else {
            hppCalMonth += delta;
            if (hppCalMonth < 0) { hppCalMonth = 11; hppCalYear--; }
            else if (hppCalMonth > 11) { hppCalMonth = 0; hppCalYear++; }
        }
        renderHppCal();
    };
    window.pickHppDay = function (iso) {
        hppDraftPreset = 'CUSTOM';
        if (!hppDraftFrom || (hppDraftFrom && hppDraftTo)) { hppDraftFrom = iso; hppDraftTo = ''; }
        else if (iso < hppDraftFrom) { hppDraftTo = hppDraftFrom; hppDraftFrom = iso; }
        else { hppDraftTo = iso; }
        document.querySelectorAll('#hppDpPopover .hp-dp-preset').forEach(b => b.classList.remove('active'));
        renderHppCal();
    };
    window.applyHppPreset = function (preset) {
        const today = new Date();
        let f = '', t = '';
        if (preset === 'TODAY') { f = t = fmtIso(today); }
        else if (preset === '7D') { const s = new Date(today); s.setDate(s.getDate() - 7); f = fmtIso(s); t = fmtIso(today); }
        else if (preset === '30D') { const s = new Date(today); s.setDate(s.getDate() - 30); f = fmtIso(s); t = fmtIso(today); }
        else if (preset === 'MONTH') { f = fmtIso(new Date(today.getFullYear(), today.getMonth(), 1)); t = fmtIso(today); }
        else if (preset === 'LAST_MONTH') { f = fmtIso(new Date(today.getFullYear(), today.getMonth() - 1, 1)); t = fmtIso(new Date(today.getFullYear(), today.getMonth(), 0)); }

        document.getElementById('hppPresetInput').value = preset;
        document.getElementById('hppDateFromInput').value = f;
        document.getElementById('hppDateToInput').value = t;
        document.getElementById('hppDateForm').submit();
    };
    window.commitHppDate = function () {
        const finalFrom = hppDraftFrom;
        const finalTo = hppDraftTo || hppDraftFrom;
        document.getElementById('hppPresetInput').value = (!finalFrom && !finalTo) ? 'ALL' : (hppDraftPreset || 'CUSTOM');
        document.getElementById('hppDateFromInput').value = finalFrom;
        document.getElementById('hppDateToInput').value = finalTo;
        document.getElementById('hppDateForm').submit();
    };
    document.addEventListener('click', function (e) {
        const wrap = document.getElementById('hppDpWrap');
        if (wrap && !wrap.contains(e.target)) {
            document.getElementById('hppDpPopover')?.classList.remove('open');
        }
    });

    // Render 2 Grafik Eksekutif HPP (Chart.js)
    const hppTrendData = @json($hppTrendChart);
    const hppCostData = @json($hppCostChart);

    function formatShortRp(val) {
        const n = Number(val || 0);
        if (n >= 1000000000) return 'Rp ' + (n / 1000000000).toFixed(1).replace('.', ',') + ' M';
        if (n >= 1000000) return 'Rp ' + (n / 1000000).toFixed(1).replace('.', ',') + ' Jt';
        if (n >= 1000) return 'Rp ' + Math.round(n / 1000).toLocaleString('id-ID') + ' Rb';
        return 'Rp ' + n.toLocaleString('id-ID');
    }

    function initHppCharts() {
        if (typeof Chart === 'undefined') return;
        const trendCanvas = document.getElementById('hppChartTrend');
        const costCanvas = document.getElementById('hppChartCost');
        if (trendCanvas) Chart.getChart(trendCanvas)?.destroy();
        if (costCanvas) Chart.getChart(costCanvas)?.destroy();

        if (trendCanvas && hppTrendData.labels && hppTrendData.labels.length) {
            const ctx = trendCanvas.getContext('2d');
            const hppTrendChartObj = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: hppTrendData.labels,
                    datasets: [
                        {
                            type: 'line',
                            label: 'HPP/Kg',
                            data: hppTrendData.hpp_kg,
                            yAxisID: 'yHpp',
                            borderColor: '#2b5b84',
                            backgroundColor: 'rgba(43, 91, 132, 0.12)',
                            fill: false,
                            cubicInterpolationMode: 'monotone',
                            tension: 0.35,
                            borderWidth: 2.3,
                            pointRadius: 4.5,
                            pointHoverRadius: 6.5,
                            pointBackgroundColor: '#ffffff',
                            pointBorderColor: '#2b5b84',
                            pointBorderWidth: 2,
                            order: 1,
                        },
                        {
                            type: 'bar',
                            label: 'Total Biaya',
                            data: hppTrendData.biaya,
                            yAxisID: 'yBiaya',
                            backgroundColor: 'rgba(184, 134, 75, 0.24)',
                            borderColor: '#b8864b',
                            borderWidth: 1.5,
                            borderRadius: 6,
                            maxBarThickness: 38,
                            order: 2,
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    animation: { duration: 650, easing: 'easeOutQuart' },
                    interaction: { mode: 'index', intersect: false },
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: '#0f172a',
                            titleColor: '#ffffff',
                            bodyColor: '#e2e8f0',
                            padding: 11,
                            cornerRadius: 9,
                            callbacks: {
                                label: (c) => {
                                    const num = Number(c.raw || 0).toLocaleString('id-ID');
                                    return c.dataset.label === 'HPP/Kg'
                                        ? ` HPP/Kg: Rp ${num}/kg`
                                        : ` Total Biaya: Rp ${num}`;
                                }
                            }
                        }
                    },
                    scales: {
                        x: {
                            grid: { display: false },
                            border: { display: false },
                            ticks: { font: { size: 11 }, color: '#64748b' }
                        },
                        yHpp: {
                            type: 'linear',
                            position: 'left',
                            beginAtZero: true,
                            grace: '15%',
                            grid: { color: '#f1f5f9' },
                            border: { display: false },
                            ticks: {
                                font: { size: 11 },
                                color: '#2b5b84',
                                maxTicksLimit: 5,
                                callback: (v) => `Rp ${Number(v).toLocaleString('id-ID')}`
                            }
                        },
                        yBiaya: {
                            type: 'linear',
                            position: 'right',
                            beginAtZero: true,
                            grace: '15%',
                            grid: { drawOnChartArea: false },
                            border: { display: false },
                            ticks: {
                                font: { size: 11 },
                                color: '#8c6d5a',
                                maxTicksLimit: 5,
                                callback: (v) => formatShortRp(v)
                            }
                        }
                    }
                }
            });

            window.setHppTrendMode = function (mode, btn) {
                document.querySelectorAll('#hppTrendSwitch .hp-chart-sw-btn').forEach(b => b.classList.remove('active'));
                if (btn) btn.classList.add('active');
                hppTrendChartObj.data.datasets[0].hidden = (mode === 'BIAYA');
                hppTrendChartObj.data.datasets[1].hidden = (mode === 'HPP');
                hppTrendChartObj.options.scales.yHpp.display = (mode !== 'BIAYA');
                hppTrendChartObj.options.scales.yBiaya.display = (mode !== 'HPP');
                hppTrendChartObj.update();
            };
        }

        if (costCanvas && hppCostData.labels && hppCostData.labels.length) {
            new Chart(costCanvas, {
                type: 'doughnut',
                data: {
                    labels: hppCostData.labels,
                    datasets: [{
                        data: hppCostData.values,
                        backgroundColor: hppCostData.colors,
                        borderColor: '#ffffff',
                        borderWidth: 2,
                        hoverOffset: 4,
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '72%',
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: '#0f172a',
                            padding: 9,
                            cornerRadius: 8,
                            callbacks: {
                                label: (c) => {
                                    const val = Number(c.raw || 0);
                                    const pct = hppCostData.total > 0 ? ((val / hppCostData.total) * 100).toFixed(1).replace('.', ',') : '0,0';
                                    return ` ${c.label}: Rp ${val.toLocaleString('id-ID')} (${pct}%)`;
                                }
                            }
                        }
                    }
                }
            });
        }
    }

    if (typeof Chart !== 'undefined') {
        initHppCharts();
    } else if (document.getElementById('hppChartTrend') || document.getElementById('hppChartCost')) {
        const s = document.createElement('script');
        s.src = 'https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js';
        s.onload = initHppCharts;
        document.head.appendChild(s);
    }
})();
</script>
@endsection

@extends('layouts.executive')

@section('title', 'Laporan Penjualan - Portal Pimpinan')

@section('content')
@php
    $baseRoute = 'gudang.po.approval_center.laporan_penjualan';
    $activeTab = in_array($tab, ['pelanggan', 'transaksi'], true) ? $tab : 'ringkasan';
    $nonPoOmzet = ($metrics['direct_omzet'] ?? 0) + ($metrics['bp_omzet'] ?? 0);
    $nonPoPct = round(($metrics['direct_pct'] ?? 0) + ($metrics['bp_pct'] ?? 0), 1);

    $activeTotalCount = match ($activeTab) {
        'pelanggan' => $salesByCustomer->total(),
        'transaksi' => $transactions->total(),
        default     => $salesByProduct->total(),
    };
    $activeTotalUnit = match ($activeTab) {
        'pelanggan' => 'pelanggan',
        'transaksi' => 'transaksi',
        default     => 'produk',
    };

    $channelLabel = match ($channel) {
        'PO'             => 'PO Langganan',
        'DIRECT'         => 'Penjualan Langsung',
        'BAHAN_PENOLONG' => 'Bahan Penolong & Bumbu',
        default          => 'Semua Saluran',
    };

    $channelBaseParams = array_filter([
        'tab'        => $activeTab,
        'preset'     => $dateInfo['preset'],
        'start_date' => $dateInfo['preset'] === 'custom' ? $dateInfo['start_date'] : null,
        'end_date'   => $dateInfo['preset'] === 'custom' ? $dateInfo['end_date'] : null,
        'per_page'   => request()->input('per_page'),
    ], fn($v) => $v !== null && $v !== '');
@endphp

<style>
    /* EXECUTIVE BOARDROOM / MACOS LINEAR ANALYTICS — PORTAL ATASAN */
    .exl-wrap {
        width: 100%;
        max-width: 100%;
    }
    .exl-header {
        display: flex;
        align-items: flex-end;
        justify-content: space-between;
        gap: 1rem;
        flex-wrap: wrap;
        margin-bottom: 1.35rem;
    }
    .exl-kicker {
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
        font-size: 0.72rem;
        font-weight: 600;
        color: #71717a;
        margin-bottom: 0.3rem;
    }
    .exl-kicker-dot {
        width: 6px;
        height: 6px;
        border-radius: 9999px;
        background: #18181b;
    }
    .exl-title-row {
        display: flex;
        align-items: center;
        gap: 0.65rem;
        flex-wrap: wrap;
    }
    .exl-title {
        font-size: 1.65rem;
        font-weight: 700;
        color: #18181b;
        letter-spacing: -0.03em;
        line-height: 1.2;
        margin: 0;
    }
    .exl-period-pill {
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
    .exl-actions {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        flex-wrap: wrap;
    }
    .exl-seg-control {
        display: inline-flex;
        align-items: center;
        background: #f4f4f5;
        border: 1px solid #e4e4e7;
        padding: 3px;
        border-radius: 10px;
        gap: 2px;
    }
    .exl-seg-item {
        display: inline-flex;
        align-items: center;
        height: 28px;
        padding: 0 0.78rem;
        border-radius: 7px;
        font-size: 0.76rem;
        font-weight: 600;
        color: #71717a;
        text-decoration: none;
        transition: all 0.15s ease;
        white-space: nowrap;
    }
    .exl-seg-item:hover { color: #18181b; }
    .exl-seg-item.active {
        background: #ffffff;
        color: #18181b;
        box-shadow: 0 1px 2px rgba(0, 0, 0, 0.08);
    }

    /* 2-Panel Executive Date Range Picker (Selaras Hasil Produksi) */
    .exl-dp-wrap { position: relative; display: inline-flex; }
    .exl-dp-trigger {
        height: 36px;
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
        padding: 0 0.85rem;
        border: 1px solid #e4e4e7;
        border-radius: 10px;
        background: #ffffff;
        color: #18181b;
        font-size: 0.78rem;
        font-weight: 600;
        cursor: pointer;
        white-space: nowrap;
        box-shadow: 0 1px 2px rgba(0, 0, 0, 0.02);
        transition: all 0.15s ease;
    }
    .exl-dp-trigger:hover { border-color: #d4d4d8; background: #fafafa; }
    .exl-dp-popover {
        display: none;
        position: absolute;
        right: 0;
        top: calc(100% + 6px);
        width: 452px;
        max-width: 92vw;
        box-sizing: border-box;
        background: #ffffff;
        border: 1px solid #e4e4e7;
        border-radius: 14px;
        box-shadow: 0 16px 36px rgba(15, 23, 42, 0.14), 0 2px 6px rgba(15, 23, 42, 0.05);
        overflow: hidden;
        z-index: 90;
    }
    .exl-dp-popover *, .exl-dp-popover *::before, .exl-dp-popover *::after { box-sizing: border-box; }
    .exl-dp-popover.open { display: block; }
    .exl-dp-body { display: flex; min-height: 256px; }
    .exl-dp-sidebar {
        width: 148px;
        flex-shrink: 0;
        background: #fafafa;
        border-right: 1px solid #e4e4e7;
        padding: 0.65rem 0.5rem;
        display: flex;
        flex-direction: column;
        gap: 2px;
    }
    .exl-dp-preset {
        width: 100%;
        text-align: left;
        padding: 0.44rem 0.65rem;
        border: none;
        border-radius: 7px;
        background: transparent;
        color: #52525b;
        font-size: 0.77rem;
        font-weight: 500;
        cursor: pointer;
        transition: all 0.12s ease;
    }
    .exl-dp-preset:hover { background: #e4e4e7; color: #18181b; }
    .exl-dp-preset.active { background: #18181b; color: #ffffff; font-weight: 600; }
    .exl-dp-calendar { flex: 1; padding: 0.75rem 0.9rem; display: flex; flex-direction: column; }
    .exl-dp-cal-head { display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.65rem; }
    .exl-dp-cal-title {
        font-size: 0.84rem;
        font-weight: 700;
        color: #18181b;
        background: transparent;
        border: none;
        border-radius: 6px;
        padding: 0.22rem 0.55rem;
        cursor: pointer;
    }
    .exl-dp-cal-title:hover { background: #f4f4f5; }
    .exl-dp-nav-btn {
        width: 26px;
        height: 26px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border: 1px solid #e4e4e7;
        border-radius: 6px;
        background: #ffffff;
        color: #3f3f46;
        font-size: 0.85rem;
        cursor: pointer;
    }
    .exl-dp-nav-btn:hover { background: #f4f4f5; color: #18181b; }
    .exl-dp-weekdays { display: grid; grid-template-columns: repeat(7, 1fr); margin-bottom: 0.25rem; }
    .exl-dp-weekdays span { text-align: center; font-size: 0.68rem; font-weight: 700; color: #a1a1aa; padding: 0.2rem 0; }
    .exl-dp-days { display: grid; grid-template-columns: repeat(7, 1fr); row-gap: 2px; }
    .exl-dp-grid-12 { display: grid; grid-template-columns: repeat(3, 1fr); gap: 0.4rem; padding-top: 0.35rem; }
    .exl-dp-cell-lg {
        height: 40px;
        border: none;
        border-radius: 8px;
        background: transparent;
        color: #27272a;
        font-size: 0.8rem;
        font-weight: 600;
        cursor: pointer;
    }
    .exl-dp-cell-lg:hover { background: #f4f4f5; }
    .exl-dp-cell-lg.is-current { background: #18181b; color: #ffffff; }
    .exl-dp-day {
        height: 30px;
        border: none;
        background: transparent;
        color: #27272a;
        font-size: 0.76rem;
        font-weight: 500;
        border-radius: 6px;
        cursor: pointer;
    }
    .exl-dp-day:hover { background: #f4f4f5; }
    .exl-dp-day.is-outside { color: #d4d4d8; }
    .exl-dp-day.is-today { font-weight: 800; color: #18181b; box-shadow: inset 0 0 0 1px #a1a1aa; }
    .exl-dp-day.in-range { background: #f4f4f5; border-radius: 0; }
    .exl-dp-day.is-start, .exl-dp-day.is-end { background: #18181b; color: #ffffff; font-weight: 700; }
    .exl-dp-footer {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 0.6rem 0.9rem;
        border-top: 1px solid #e4e4e7;
        background: #fafafa;
        font-size: 0.74rem;
        color: #52525b;
    }
    .exl-select,
    .exl-date {
        height: 36px;
        padding: 0 0.75rem;
        border-radius: 10px;
        border: 1px solid #e4e4e7;
        background: #ffffff;
        color: #18181b;
        font-size: 0.78rem;
        font-weight: 600;
        outline: none;
        cursor: pointer;
        box-shadow: 0 1px 2px rgba(0, 0, 0, 0.02);
    }
    .exl-select:focus,
    .exl-date:focus { border-color: #18181b; }
    .exl-btn-ghost {
        height: 36px;
        padding: 0 0.85rem;
        border-radius: 10px;
        border: 1px solid #e4e4e7;
        background: #ffffff;
        color: #18181b;
        font-size: 0.78rem;
        font-weight: 600;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
        cursor: pointer;
        box-shadow: 0 1px 2px rgba(0, 0, 0, 0.02);
        transition: all 0.15s ease;
        white-space: nowrap;
    }
    .exl-btn-ghost:hover {
        background: #fafafa;
        border-color: #d4d4d8;
    }

    /* 4 EXECUTIVE ZINC KPI CARDS (SERAGAM PUTIH BERSIH) */
    .exl-kpi-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 0.9rem;
        margin-bottom: 1.15rem;
    }
    @media (max-width: 1120px) {
        .exl-kpi-grid { grid-template-columns: repeat(2, 1fr); }
    }
    @media (max-width: 600px) {
        .exl-kpi-grid { grid-template-columns: 1fr; }
    }
    .exl-hero-card {
        background: linear-gradient(145deg, #18181b 0%, #27272a 100%);
        border: 1px solid #18181b;
        border-radius: 16px;
        padding: 1.15rem 1.3rem;
        color: #ffffff;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        box-shadow: 0 8px 20px -10px rgba(24, 24, 27, 0.45);
    }
    .exl-hero-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.5rem;
        margin-bottom: 0.65rem;
    }
    .exl-hero-label {
        font-size: 0.72rem;
        font-weight: 600;
        letter-spacing: 0.04em;
        text-transform: uppercase;
        color: #a1a1aa;
    }
    .exl-hero-chip {
        font-size: 0.69rem;
        font-weight: 600;
        padding: 0.16rem 0.55rem;
        border-radius: 9999px;
        background: rgba(255, 255, 255, 0.12);
        color: #f4f4f5;
        white-space: nowrap;
    }
    .exl-hero-val {
        font-size: 1.65rem;
        font-weight: 700;
        letter-spacing: -0.025em;
        line-height: 1.15;
        font-variant-numeric: tabular-nums;
        color: #ffffff;
    }
    .exl-hero-sub {
        font-size: 0.75rem;
        color: #a1a1aa;
        margin-top: 0.65rem;
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }
    .exl-kpi-card {
        background: #ffffff;
        border: 1px solid #e4e4e7;
        border-radius: 16px;
        padding: 1.15rem 1.25rem;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        box-shadow: 0 1px 2px rgba(0, 0, 0, 0.02);
        transition: border-color 0.15s ease, transform 0.15s ease;
    }
    .exl-kpi-card:hover {
        border-color: #d4d4d8;
        transform: translateY(-1px);
    }
    .exl-kpi-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.5rem;
        margin-bottom: 0.65rem;
    }
    .exl-kpi-label {
        font-size: 0.72rem;
        font-weight: 600;
        letter-spacing: 0.04em;
        text-transform: uppercase;
        color: #71717a;
    }
    .exl-kpi-chip {
        font-size: 0.69rem;
        font-weight: 700;
        padding: 0.16rem 0.55rem;
        border-radius: 9999px;
        background: #f4f4f5;
        color: #3f3f46;
        white-space: nowrap;
    }
    .exl-kpi-chip.emerald { background: #ecfdf5; color: #047857; }
    .exl-kpi-chip.amber { background: #fffbeb; color: #b45309; }
    .exl-kpi-val {
        font-size: 1.4rem;
        font-weight: 700;
        letter-spacing: -0.02em;
        line-height: 1.2;
        color: #18181b;
        font-variant-numeric: tabular-nums;
    }
    .exl-kpi-sub {
        font-size: 0.74rem;
        color: #71717a;
        margin-top: 0.6rem;
    }

    /* 2 ANALYTICAL CHARTS (SELARAS 100% LAPORAN HPP & HASIL PRODUKSI) */
    .exl-charts-grid {
        display: grid;
        grid-template-columns: minmax(0, 1.55fr) minmax(0, 1fr);
        gap: 1rem;
        margin-bottom: 1.25rem;
    }
    @media (max-width: 1024px) {
        .exl-charts-grid { grid-template-columns: 1fr; }
    }
    .exl-panel {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 1rem 1.15rem;
        display: flex;
        flex-direction: column;
    }
    .exl-panel-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        margin-bottom: 0.85rem;
    }
    .exl-panel-title {
        font-size: 0.875rem;
        font-weight: 700;
        color: #0f172a;
        margin: 0;
    }
    .exl-mode-badge {
        font-size: 0.7rem;
        font-weight: 600;
        color: #64748b;
        background: #f1f5f9;
        padding: 0.12rem 0.45rem;
        border-radius: 5px;
        margin-left: 0.35rem;
        vertical-align: middle;
    }
    .exl-panel-sub {
        font-size: 0.74rem;
        color: #64748b;
        margin-top: 0.15rem;
    }
    .exl-chart-box {
        position: relative;
        width: 100%;
        height: 220px;
    }
    .exl-donut-wrap {
        display: flex;
        align-items: center;
        gap: 1.2rem;
        height: 220px;
    }
    @media (max-width: 560px) {
        .exl-donut-wrap { flex-direction: column; height: auto; }
    }
    .exl-donut-canvas {
        position: relative;
        width: 170px;
        height: 170px;
        flex-shrink: 0;
    }
    .exl-donut-center {
        position: absolute;
        inset: 0;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        pointer-events: none;
        text-align: center;
        padding: 0 12px;
    }
    .exl-donut-center-val {
        font-size: 0.92rem;
        font-weight: 800;
        color: #0f172a;
        line-height: 1.15;
        font-variant-numeric: tabular-nums;
    }
    .exl-donut-center-lbl {
        font-size: 0.65rem;
        font-weight: 600;
        color: #64748b;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        margin-top: 2px;
    }
    .exl-donut-legend {
        flex: 1;
        display: flex;
        flex-direction: column;
        gap: 0.65rem;
        min-width: 0;
    }
    .exl-legend-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 0.5rem;
        padding-bottom: 0.5rem;
        border-bottom: 1px solid #f4f4f5;
        font-size: 0.76rem;
    }
    .exl-legend-row:last-child { border-bottom: none; padding-bottom: 0; }

    /* SECTION TOOLBAR ABOVE TABLE CARD (SELARAS 100% REKAPITULASI HPP TERPADU) */
    .exl-section-head {
        display: flex;
        align-items: flex-end;
        justify-content: space-between;
        gap: 0.75rem;
        flex-wrap: wrap;
        margin-bottom: 0.65rem;
    }
    .exl-section-title {
        font-size: 0.95rem;
        font-weight: 700;
        color: #0f172a;
        margin: 0;
        line-height: 1.25;
    }
    .exl-section-sub {
        font-size: 0.75rem;
        color: #64748b;
        margin-top: 0.15rem;
    }
    .exl-section-toolbar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        flex-wrap: wrap;
        margin-bottom: 0.75rem;
    }
    .exl-filter-select {
        height: 34px;
        padding: 0 0.75rem;
        border-radius: 8px;
        border: 1px solid #e2e8f0;
        background: #ffffff;
        color: #334155;
        font-size: 0.79rem;
        font-weight: 500;
        outline: none;
        cursor: pointer;
    }
    .exl-filter-select:focus { border-color: #18181b; color: #18181b; }
    .exl-data-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        overflow: hidden;
        box-shadow: 0 1px 2px rgba(0, 0, 0, 0.02);
        margin-bottom: 2rem;
    }
    .exl-tab-pills {
        display: inline-flex;
        align-items: center;
        gap: 3px;
        background: #f4f4f5;
        padding: 3px;
        border-radius: 10px;
    }
    .exl-tab-btn {
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
        padding: 0.38rem 0.85rem;
        border-radius: 7px;
        border: none;
        background: transparent;
        font-size: 0.79rem;
        font-weight: 600;
        color: #71717a;
        cursor: pointer;
        font-family: inherit;
        transition: all 0.15s ease;
    }
    .exl-tab-btn:hover { color: #18181b; }
    .exl-tab-btn.active {
        background: #ffffff;
        color: #18181b;
        font-weight: 700;
        box-shadow: 0 1px 2px rgba(0, 0, 0, 0.06);
    }
    .exl-tab-count {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 19px;
        height: 19px;
        padding: 0 5px;
        border-radius: 9999px;
        font-size: 0.68rem;
        font-weight: 700;
        background: #e4e4e7;
        color: #52525b;
    }
    .exl-tab-btn.active .exl-tab-count {
        background: #18181b;
        color: #ffffff;
    }
    .exl-table-filters {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        flex-wrap: wrap;
    }
    .exl-search-wrap {
        position: relative;
        width: 245px;
        max-width: 100%;
    }
    .exl-search-wrap svg {
        position: absolute;
        left: 0.72rem;
        top: 50%;
        transform: translateY(-50%);
        color: #a1a1aa;
        pointer-events: none;
    }
    .exl-search-input {
        width: 100%;
        box-sizing: border-box;
        height: 34px;
        padding: 0 0.75rem 0 2.1rem;
        border-radius: 9px;
        border: 1px solid #e4e4e7;
        background: #fafafa;
        color: #18181b;
        font-size: 0.79rem;
        outline: none;
        transition: all 0.15s ease;
    }
    .exl-search-input:focus {
        background: #ffffff;
        border-color: #18181b;
    }
    .exl-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 0.8125rem;
        text-align: left;
    }
    .exl-table thead th {
        background: #fafafa;
        color: #71717a;
        font-size: 0.7rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        padding: 0.78rem 1rem;
        border-bottom: 1px solid #e4e4e7;
        white-space: nowrap;
    }
    .exl-table tbody td {
        padding: 0.82rem 1rem;
        border-bottom: 1px solid #f4f4f5;
        color: #27272a;
        vertical-align: middle;
    }
    .exl-table tbody tr:hover td { background: #fafafa; }
    .exl-table tfoot td {
        padding: 0.8rem 1rem;
        background: #fafafa;
        border-top: 1.5px solid #e4e4e7;
        font-weight: 700;
        color: #18181b;
    }
    .exl-badge {
        display: inline-flex;
        align-items: center;
        padding: 2px 8px;
        border-radius: 6px;
        font-size: 0.7rem;
        font-weight: 700;
        white-space: nowrap;
    }
    .exl-badge.dark { background: #18181b; color: #ffffff; }
    .exl-badge.zinc { background: #f4f4f5; color: #3f3f46; border: 1px solid #e4e4e7; }
    .exl-badge.emerald { background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; }
    .exl-badge.amber { background: #fffbeb; color: #b45309; border: 1px solid #fde68a; }
    .exl-badge.red { background: #fff1f2; color: #be123c; border: 1px solid #fecdd3; }
</style>

<div class="exl-wrap">
    {{-- 1. OPEN-CANVAS EXECUTIVE HEADER + FLOATING CONTROLS --}}
    <div class="exl-header">
        <div>
            <div class="exl-kicker">
                <span class="exl-kicker-dot"></span>
                <span>Monitoring &amp; Audit &bull; PT Mirasa Food Industry</span>
            </div>
            <div class="exl-title-row">
                <h1 class="exl-title">Laporan Penjualan</h1>
                <span class="exl-period-pill">{{ $dateInfo['label'] }}</span>
            </div>
        </div>

        @php
            $dpTriggerLabel = match ($dateInfo['preset']) {
                'all'          => 'Semua Periode',
                'today'        => 'Hari Ini',
                'yesterday'    => 'Kemarin',
                'this_week'    => 'Minggu Ini',
                'this_month'   => 'Bulan Ini',
                'last_month'   => 'Bulan Lalu',
                'this_quarter' => 'Kuartal Ini',
                'this_year'    => 'Tahun Ini',
                default        => $dateInfo['label'],
            };
        @endphp
        <div class="exl-actions">
            {{-- macOS Segmented Channel Switch --}}
            <div class="exl-seg-control">
                <a href="{{ route($baseRoute, array_merge($channelBaseParams, ['channel' => 'ALL'])) }}"
                   class="exl-seg-item {{ $channel === 'ALL' ? 'active' : '' }}">Semua</a>
                <a href="{{ route($baseRoute, array_merge($channelBaseParams, ['channel' => 'PO'])) }}"
                   class="exl-seg-item {{ $channel === 'PO' ? 'active' : '' }}">PO</a>
                <a href="{{ route($baseRoute, array_merge($channelBaseParams, ['channel' => 'DIRECT'])) }}"
                   class="exl-seg-item {{ $channel === 'DIRECT' ? 'active' : '' }}">Langsung</a>
                <a href="{{ route($baseRoute, array_merge($channelBaseParams, ['channel' => 'BAHAN_PENOLONG'])) }}"
                   class="exl-seg-item {{ $channel === 'BAHAN_PENOLONG' ? 'active' : '' }}">Bumbu/BP</a>
            </div>

            {{-- 2-Panel Executive Date Range Picker (Selaras Hasil Produksi) --}}
            <form id="lapGlobalScopeForm" method="GET" action="{{ route($baseRoute) }}" style="margin: 0;">
                <input type="hidden" name="tab" value="{{ $activeTab }}">
                <input type="hidden" name="channel" id="filterChannel" value="{{ $channel }}">
                <input type="hidden" name="preset" id="filterPreset" value="{{ $dateInfo['preset'] }}">
                <input type="hidden" name="start_date" id="lapStartDate" value="{{ $dateInfo['start_date'] }}">
                <input type="hidden" name="end_date" id="lapEndDate" value="{{ $dateInfo['end_date'] }}">

                <div class="exl-dp-wrap">
                    <button type="button" class="exl-dp-trigger" onclick="toggleExlDp(event)">
                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                        <span>{{ $dpTriggerLabel }}</span>
                    </button>

                    <div id="exlDpPopover" class="exl-dp-popover" onclick="event.stopPropagation()">
                        <div class="exl-dp-body">
                            <div class="exl-dp-sidebar">
                                <button type="button" class="exl-dp-preset {{ $dateInfo['preset'] === 'all' ? 'active' : '' }}" onclick="applyExlPreset('all')">Semua Periode</button>
                                <button type="button" class="exl-dp-preset {{ $dateInfo['preset'] === 'today' ? 'active' : '' }}" onclick="applyExlPreset('today')">Hari Ini</button>
                                <button type="button" class="exl-dp-preset {{ $dateInfo['preset'] === 'this_week' ? 'active' : '' }}" onclick="applyExlPreset('this_week')">Minggu Ini</button>
                                <button type="button" class="exl-dp-preset {{ $dateInfo['preset'] === 'this_month' ? 'active' : '' }}" onclick="applyExlPreset('this_month')">Bulan Ini</button>
                                <button type="button" class="exl-dp-preset {{ $dateInfo['preset'] === 'last_month' ? 'active' : '' }}" onclick="applyExlPreset('last_month')">Bulan Lalu</button>
                                <button type="button" class="exl-dp-preset {{ $dateInfo['preset'] === 'this_year' ? 'active' : '' }}" onclick="applyExlPreset('this_year')">Tahun Ini</button>
                            </div>
                            <div class="exl-dp-calendar">
                                <div class="exl-dp-cal-head">
                                    <button type="button" class="exl-dp-nav-btn" onclick="shiftExlCalNav(-1)" title="Sebelumnya">&lsaquo;</button>
                                    <button type="button" id="exlCalTitle" class="exl-dp-cal-title" onclick="cycleExlCalView()">-</button>
                                    <button type="button" class="exl-dp-nav-btn" onclick="shiftExlCalNav(1)" title="Berikutnya">&rsaquo;</button>
                                </div>
                                <div id="exlCalWeekdays" class="exl-dp-weekdays">
                                    <span>Min</span><span>Sen</span><span>Sel</span><span>Rab</span><span>Kam</span><span>Jum</span><span>Sab</span>
                                </div>
                                <div id="exlCalDays" class="exl-dp-days"></div>
                            </div>
                        </div>
                        <div class="exl-dp-footer">
                            <span id="exlDpSummary">{{ $dateInfo['label'] }}</span>
                            <div style="display: flex; align-items: center; gap: 0.45rem;">
                                <button type="button" onclick="applyExlPreset('this_month')" style="background: none; border: none; color: #71717a; font-size: 0.75rem; font-weight: 600; cursor: pointer;">Bulan Ini</button>
                                <button type="button" onclick="commitExlDate()" style="padding: 0.34rem 0.85rem; border-radius: 7px; border: 1px solid #18181b; background: #18181b; color: #ffffff; font-size: 0.75rem; font-weight: 600; cursor: pointer;">Terapkan</button>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>

    {{-- 2. 4 KARTU KPI SERAGAM PUTIH BERSIH --}}
    <div class="exl-kpi-grid">
        <div class="exl-kpi-card">
            <div class="exl-kpi-top">
                <span class="exl-kpi-label">Total Omzet</span>
                <span class="exl-kpi-chip">{{ $channelLabel }}</span>
            </div>
            <div class="exl-kpi-val">Rp {{ number_format($metrics['total_omzet'], 0, ',', '.') }}</div>
            <div class="exl-kpi-sub">
                {{ number_format($metrics['total_transaksi'], 0, ',', '.') }} transaksi sah &bull; {{ number_format($metrics['total_qty'], 0, ',', '.') }} Unit terjual
            </div>
        </div>

        <div class="exl-kpi-card">
            <div class="exl-kpi-top">
                <span class="exl-kpi-label">PO Langganan</span>
                <span class="exl-kpi-chip">{{ $metrics['po_pct'] }}%</span>
            </div>
            <div class="exl-kpi-val">Rp {{ number_format($metrics['po_omzet'], 0, ',', '.') }}</div>
            <div class="exl-kpi-sub">{{ number_format($metrics['po_count'], 0, ',', '.') }} pesanan B2B komersial</div>
        </div>

        <div class="exl-kpi-card">
            <div class="exl-kpi-top">
                <span class="exl-kpi-label">Langsung &amp; Bumbu/BP</span>
                <span class="exl-kpi-chip emerald">{{ $nonPoPct }}%</span>
            </div>
            <div class="exl-kpi-val">Rp {{ number_format($nonPoOmzet, 0, ',', '.') }}</div>
            <div class="exl-kpi-sub">{{ $metrics['direct_count'] }} Langsung &bull; {{ $metrics['bp_count'] ?? 0 }} Bumbu/BP</div>
        </div>

        <div class="exl-kpi-card">
            <div class="exl-kpi-top">
                <span class="exl-kpi-label">Sisa Piutang</span>
                <span class="exl-kpi-chip {{ $metrics['total_piutang'] > 0 ? 'amber' : 'emerald' }}">
                    {{ $metrics['total_piutang'] > 0 ? 'Berjalan' : 'Lunas' }}
                </span>
            </div>
            <div class="exl-kpi-val" style="color: {{ $metrics['total_piutang'] > 0 ? '#b45309' : '#18181b' }};">
                Rp {{ number_format($metrics['total_piutang'], 0, ',', '.') }}
            </div>
            <div class="exl-kpi-sub">Tagihan faktur komersial belum lunas</div>
        </div>
    </div>

    {{-- 3. 2 EXECUTIVE ANALYTICAL CHARTS (SELARAS 100% LAPORAN HPP & HASIL PRODUKSI) --}}
    @php
        $totOmzetVal = (float) ($metrics['total_omzet'] ?? 0);
        if ($totOmzetVal >= 1000000000) {
            $omzetCenterTxt = 'Rp ' . number_format($totOmzetVal / 1000000000, 2, ',', '.') . ' M';
        } elseif ($totOmzetVal >= 1000000) {
            $omzetCenterTxt = 'Rp ' . number_format($totOmzetVal / 1000000, 2, ',', '.') . ' Jt';
        } elseif ($totOmzetVal >= 1000) {
            $omzetCenterTxt = 'Rp ' . number_format($totOmzetVal / 1000, 0, ',', '.') . ' Rb';
        } else {
            $omzetCenterTxt = 'Rp ' . number_format($totOmzetVal, 0, ',', '.');
        }
    @endphp
    <div class="exl-charts-grid">
        <div class="exl-panel">
            <div class="exl-panel-head">
                <div>
                    <div class="exl-panel-title">
                        Tren Omzet Penjualan
                        <span class="exl-mode-badge">{{ $trendChart['granularity'] }}</span>
                    </div>
                    <div class="exl-panel-sub">Pergerakan total omzet &bull; {{ $dateInfo['label'] }}</div>
                </div>
            </div>
            <div class="exl-chart-box">
                @if (count($trendChart['labels']) > 0)
                    <canvas id="lapTrendChart"></canvas>
                @else
                    <div style="height: 100%; display: flex; align-items: center; justify-content: center; color: #a1a1aa; font-size: 0.8125rem;">
                        Belum ada data penjualan pada periode ini.
                    </div>
                @endif
            </div>
        </div>

        <div class="exl-panel">
            <div class="exl-panel-head">
                <div>
                    <div class="exl-panel-title">
                        Komposisi Saluran
                        <span class="exl-mode-badge">3 Jalur</span>
                    </div>
                    <div class="exl-panel-sub">Kontribusi jalur penjualan periode terpilih</div>
                </div>
            </div>
            @if ($metrics['total_omzet'] > 0)
                <div class="exl-donut-wrap">
                    <div class="exl-donut-canvas">
                        <canvas id="lapChannelChart"></canvas>
                        <div class="exl-donut-center">
                            <span class="exl-donut-center-val">{{ $omzetCenterTxt }}</span>
                            <span class="exl-donut-center-lbl">Total Omzet</span>
                        </div>
                    </div>
                    <div class="exl-donut-legend">
                        <div class="exl-legend-row">
                            <span style="display: inline-flex; align-items: center; gap: 0.45rem; font-weight: 600; color: #3f3f46;">
                                <span style="width: 8px; height: 8px; border-radius: 9999px; background: #2b5b84;"></span>PO Langganan
                            </span>
                            <span style="text-align: right; font-variant-numeric: tabular-nums;">
                                <strong style="color: #18181b;">Rp {{ number_format($metrics['po_omzet'], 0, ',', '.') }}</strong>
                                <div style="font-size: 0.7rem; color: #71717a;">{{ $metrics['po_pct'] }}% ({{ $metrics['po_count'] }})</div>
                            </span>
                        </div>
                        <div class="exl-legend-row">
                            <span style="display: inline-flex; align-items: center; gap: 0.45rem; font-weight: 600; color: #3f3f46;">
                                <span style="width: 8px; height: 8px; border-radius: 9999px; background: #4e7a6b;"></span>Penjualan Langsung
                            </span>
                            <span style="text-align: right; font-variant-numeric: tabular-nums;">
                                <strong style="color: #18181b;">Rp {{ number_format($metrics['direct_omzet'], 0, ',', '.') }}</strong>
                                <div style="font-size: 0.7rem; color: #71717a;">{{ $metrics['direct_pct'] }}% ({{ $metrics['direct_count'] }})</div>
                            </span>
                        </div>
                        <div class="exl-legend-row">
                            <span style="display: inline-flex; align-items: center; gap: 0.45rem; font-weight: 600; color: #3f3f46;">
                                <span style="width: 8px; height: 8px; border-radius: 9999px; background: #b8864b;"></span>Bahan Penolong
                            </span>
                            <span style="text-align: right; font-variant-numeric: tabular-nums;">
                                <strong style="color: #18181b;">Rp {{ number_format($metrics['bp_omzet'] ?? 0, 0, ',', '.') }}</strong>
                                <div style="font-size: 0.7rem; color: #71717a;">{{ $metrics['bp_pct'] ?? 0 }}% ({{ $metrics['bp_count'] ?? 0 }})</div>
                            </span>
                        </div>
                    </div>
                </div>
            @else
                <div style="height: 220px; display: flex; align-items: center; justify-content: center; color: #a1a1aa; font-size: 0.8125rem;">
                    Belum ada komposisi saluran pada periode ini.
                </div>
            @endif
        </div>
    </div>

    {{-- 4. JUDUL SEKSI + TOOLBAR DI ATAS CANVAS + KARTU TABEL PUTIH (SELARAS REKAPITULASI HPP TERPADU) --}}
    @php
        $hasTableFilter = !empty($search) || !empty($kategori) || !empty($klasifikasi) || !empty($paymentStatus);
    @endphp
    <div class="exl-section-head">
        <div>
            <h2 class="exl-section-title">Rekapitulasi Penjualan</h2>
        </div>
    </div>

    <div class="exl-section-toolbar">
        <div class="exl-tab-pills">
            <button type="button" onclick="switchLaporanTab('ringkasan')" class="exl-tab-btn {{ $activeTab === 'ringkasan' ? 'active' : '' }}">
                <span>Rekap Produk</span>
                <span class="exl-tab-count lap-switcher-badge">{{ number_format($salesByProduct->total(), 0, ',', '.') }}</span>
            </button>
            <button type="button" onclick="switchLaporanTab('pelanggan')" class="exl-tab-btn {{ $activeTab === 'pelanggan' ? 'active' : '' }}">
                <span>Rekap Pelanggan</span>
                <span class="exl-tab-count lap-switcher-badge">{{ number_format($salesByCustomer->total(), 0, ',', '.') }}</span>
            </button>
            <button type="button" onclick="switchLaporanTab('transaksi')" class="exl-tab-btn {{ $activeTab === 'transaksi' ? 'active' : '' }}">
                <span>Buku Transaksi</span>
                <span class="exl-tab-count lap-switcher-badge">{{ number_format($transactions->total(), 0, ',', '.') }}</span>
            </button>
        </div>

        <form id="lapFilterForm" method="GET" action="{{ route($baseRoute) }}" class="exl-table-filters">
            <input type="hidden" name="tab" id="lapActiveTabInput" value="{{ $activeTab }}">

            <div class="exl-search-wrap">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                <input type="text" id="lapSearchInput" name="search" value="{{ $search }}" autocomplete="off" class="exl-search-input"
                       style="background: #ffffff; border-color: #e2e8f0;"
                       placeholder="{{ $activeTab === 'ringkasan' ? 'Cari produk...' : ($activeTab === 'pelanggan' ? 'Cari pelanggan...' : 'Cari transaksi / faktur...') }}">
            </div>

            @if ($activeTab === 'ringkasan')
                <select id="filterKategori" name="kategori" class="exl-filter-select" aria-label="Kategori Produk">
                    <option value="">Semua Kategori</option>
                    @foreach ($availableCategories as $kat)
                        <option value="{{ $kat }}" {{ $kategori === $kat ? 'selected' : '' }}>{{ $kat }}</option>
                    @endforeach
                </select>
            @elseif ($activeTab === 'pelanggan')
                <select id="filterKlasifikasi" name="klasifikasi" class="exl-filter-select" aria-label="Klasifikasi Customer">
                    <option value="">Semua Klasifikasi</option>
                    @foreach ($availableClassifications as $klas)
                        <option value="{{ $klas }}" {{ $klasifikasi === $klas ? 'selected' : '' }}>{{ $klas }}</option>
                    @endforeach
                </select>
            @elseif ($activeTab === 'transaksi')
                <select id="filterPaymentStatus" name="payment_status" class="exl-filter-select" aria-label="Status Pembayaran">
                    <option value="">Semua Status</option>
                    <option value="LUNAS" {{ $paymentStatus === 'LUNAS' ? 'selected' : '' }}>Lunas</option>
                    <option value="PIUTANG" {{ $paymentStatus === 'PIUTANG' ? 'selected' : '' }}>Piutang</option>
                    <option value="TAK_TERTAGIH" {{ $paymentStatus === 'TAK_TERTAGIH' ? 'selected' : '' }}>Tak Tertagih</option>
                    <option value="BELUM_DITAGIH" {{ $paymentStatus === 'BELUM_DITAGIH' ? 'selected' : '' }}>Belum Ditagih</option>
                </select>
            @endif

            <button type="button" id="btnResetLapTableFilter" class="exl-btn-ghost"
                    style="height: 34px; padding: 0 0.7rem; font-weight: 500; border-color: #e2e8f0; display: {{ $hasTableFilter ? 'inline-flex' : 'none' }};">Reset</button>
        </form>
    </div>

    <div class="exl-data-card">
        <div id="lapTableContainer">
            @if ($activeTab === 'ringkasan')
                <div style="overflow-x: auto;">
                    <table class="exl-table">
                        <thead>
                            <tr>
                                <th style="width: 44px; text-align: center;">No.</th>
                                <th>Kode Produk</th>
                                <th>Nama Produk</th>
                                <th>Kategori</th>
                                <th style="text-align: right;">Qty Terjual</th>
                                <th style="text-align: right;">Rata-rata Harga</th>
                                <th style="text-align: right;">Total Omzet</th>
                                <th style="text-align: right;">Pangsa</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($salesByProduct as $idx => $item)
                                <tr>
                                    <td style="text-align: center; color: #a1a1aa; font-weight: 600;">{{ $salesByProduct->firstItem() + $idx }}</td>
                                    <td style="font-family: monospace; font-weight: 600; color: #52525b;">{{ $item->barang_cd }}</td>
                                    <td>
                                        <div style="font-weight: 700; color: #18181b;">{{ $item->barang_nm }}</div>
                                        <div style="font-size: 0.72rem; color: #71717a;">{{ $item->frekuensi_pesanan }} transaksi</div>
                                    </td>
                                    <td><span class="exl-badge zinc">{{ $item->jenis_barang_nm }}</span></td>
                                    <td style="text-align: right; font-weight: 700; font-variant-numeric: tabular-nums;">
                                        {{ number_format((float) $item->total_qty, 0, ',', '.') }}
                                        <span style="font-size: 0.73rem; font-weight: 500; color: #71717a;">{{ $item->satuan_nm }}</span>
                                    </td>
                                    <td style="text-align: right; font-variant-numeric: tabular-nums;">Rp {{ number_format((float) $item->avg_harga, 0, ',', '.') }}</td>
                                    <td style="text-align: right; font-weight: 700; font-variant-numeric: tabular-nums;">Rp {{ number_format((float) $item->total_omzet, 0, ',', '.') }}</td>
                                    <td style="text-align: right; font-weight: 600; color: #52525b; font-variant-numeric: tabular-nums;">{{ $item->kontribusi_pct }}%</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" style="text-align: center; padding: 2.75rem 1rem; color: #a1a1aa;">Tidak ada data produk terjual pada periode ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                        @if ($salesByProduct->total() > 0)
                            <tfoot>
                                <tr>
                                    <td colspan="4" style="text-align: right; color: #52525b;">TOTAL KESELURUHAN:</td>
                                    <td style="text-align: right; font-variant-numeric: tabular-nums;">{{ number_format($productTotals['qty'], 0, ',', '.') }} Unit</td>
                                    <td></td>
                                    <td style="text-align: right; font-variant-numeric: tabular-nums;">Rp {{ number_format($productTotals['omzet'], 0, ',', '.') }}</td>
                                    <td style="text-align: right;">100.0%</td>
                                </tr>
                            </tfoot>
                        @endif
                    </table>
                </div>
                @include('penjualan.partials.pagination-modern', ['paginator' => $salesByProduct, 'unit' => 'produk'])
            @endif

            @if ($activeTab === 'pelanggan')
                <div style="overflow-x: auto;">
                    <table class="exl-table">
                        <thead>
                            <tr>
                                <th style="width: 44px; text-align: center;">No.</th>
                                <th>Kode Customer</th>
                                <th>Nama Pelanggan</th>
                                <th>Klasifikasi</th>
                                <th style="text-align: center;">Transaksi</th>
                                <th style="text-align: right;">Total Pembelian</th>
                                <th style="text-align: right;">Sisa Piutang</th>
                                <th style="text-align: right;">Pangsa</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($salesByCustomer as $idx => $cust)
                                <tr>
                                    <td style="text-align: center; color: #a1a1aa; font-weight: 600;">{{ $salesByCustomer->firstItem() + $idx }}</td>
                                    <td style="font-family: monospace; font-weight: 600; color: #52525b;">{{ $cust->customer_cd }}</td>
                                    <td style="font-weight: 700; color: #18181b;">{{ $cust->customer_nm }}</td>
                                    <td><span class="exl-badge {{ strtoupper((string) $cust->klasifikasi) === 'IFM' ? 'dark' : 'zinc' }}">{{ $cust->klasifikasi }}</span></td>
                                    <td style="text-align: center; font-weight: 600;">{{ number_format($cust->total_transaksi, 0, ',', '.') }} transaksi</td>
                                    <td style="text-align: right; font-weight: 700; font-variant-numeric: tabular-nums;">Rp {{ number_format((float) $cust->total_omzet, 0, ',', '.') }}</td>
                                    <td style="text-align: right; font-weight: 700; font-variant-numeric: tabular-nums; color: {{ (float) $cust->total_sisa_piutang > 0 ? '#b45309' : '#047857' }};">
                                        {{ (float) $cust->total_sisa_piutang > 0 ? 'Rp ' . number_format((float) $cust->total_sisa_piutang, 0, ',', '.') : 'Lunas' }}
                                    </td>
                                    <td style="text-align: right; font-weight: 600; color: #52525b; font-variant-numeric: tabular-nums;">{{ $cust->kontribusi_pct }}%</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" style="text-align: center; padding: 2.75rem 1rem; color: #a1a1aa;">Tidak ada data pelanggan pada periode ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                        @if ($salesByCustomer->total() > 0)
                            <tfoot>
                                <tr>
                                    <td colspan="4" style="text-align: right; color: #52525b;">TOTAL KESELURUHAN:</td>
                                    <td style="text-align: center;">{{ number_format($customerTotals['transaksi'], 0, ',', '.') }} transaksi</td>
                                    <td style="text-align: right; font-variant-numeric: tabular-nums;">Rp {{ number_format($customerTotals['omzet'], 0, ',', '.') }}</td>
                                    <td style="text-align: right; color: {{ $customerTotals['piutang'] > 0 ? '#b45309' : '#047857' }}; font-variant-numeric: tabular-nums;">Rp {{ number_format($customerTotals['piutang'], 0, ',', '.') }}</td>
                                    <td style="text-align: right;">100.0%</td>
                                </tr>
                            </tfoot>
                        @endif
                    </table>
                </div>
                @include('penjualan.partials.pagination-modern', ['paginator' => $salesByCustomer, 'unit' => 'pelanggan'])
            @endif

            @if ($activeTab === 'transaksi')
                <div style="overflow-x: auto;">
                    <table class="exl-table">
                        <thead>
                            <tr>
                                <th style="width: 44px; text-align: center;">No.</th>
                                <th>No. Transaksi</th>
                                <th>Saluran</th>
                                <th>Tanggal</th>
                                <th>Pelanggan</th>
                                <th>Dokumen Terkait</th>
                                <th style="text-align: right;">Total Nilai</th>
                                <th style="text-align: center;">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($transactions as $idx => $trx)
                                @php
                                    $soNoUpper = strtoupper((string) ($trx->so_no ?? ''));
                                    $custPoUpper = strtoupper((string) ($trx->customer_po_no ?? ''));
                                    $isBp = str_contains($soNoUpper, '/JBP/') || str_starts_with($soNoUpper, 'PBP-') || str_starts_with($custPoUpper, 'PENJUALAN BAHAN PENOLONG');
                                    $isDirect = !$isBp && (str_contains($soNoUpper, '/PJL/') || str_starts_with($soNoUpper, 'DIR-') || str_starts_with($custPoUpper, 'PENJUALAN LANGSUNG'));
                                    $detailUrl = $isBp
                                        ? route('penjualan.bahan-penolong.show', $trx->so_id)
                                        : ($isDirect ? route('penjualan.langsung.show', $trx->so_id) : route('penjualan.so.show', $trx->so_id));
                                    $fakturItem = $trx->faktur;
                                @endphp
                                <tr>
                                    <td style="text-align: center; color: #a1a1aa; font-weight: 600;">{{ $transactions->firstItem() + $idx }}</td>
                                    <td style="white-space: nowrap;">
                                        <a href="{{ $detailUrl }}" target="_blank" rel="noopener" style="font-weight: 700; color: #18181b; font-family: monospace; text-decoration: none;" onmouseover="this.style.textDecoration='underline'" onmouseout="this.style.textDecoration='none'">
                                            {{ $trx->so_no }}
                                        </a>
                                    </td>
                                    <td>
                                        @if ($isBp)
                                            <span class="exl-badge zinc">Bahan Penolong</span>
                                        @elseif ($isDirect)
                                            <span class="exl-badge emerald">Penjualan Langsung</span>
                                        @else
                                            <span class="exl-badge dark">PO Langganan</span>
                                        @endif
                                    </td>
                                    <td style="font-weight: 600; color: #3f3f46; font-variant-numeric: tabular-nums; white-space: nowrap;">
                                        {{ \Carbon\Carbon::parse($trx->so_tgl)->format('d/m/Y') }}
                                    </td>
                                    <td>
                                        <div style="font-weight: 700; color: #18181b;">{{ $trx->customer?->customer_nm ?? 'Pelanggan Umum' }}</div>
                                        @if ($trx->customer?->customer_cd)
                                            <div style="font-size: 0.72rem; color: #71717a;">{{ $trx->customer->customer_cd }}</div>
                                        @endif
                                    </td>
                                    <td style="font-size: 0.75rem; color: #52525b;">
                                        @if ($isBp || $isDirect)
                                            <span style="color: #71717a;">Nota Kontan</span>
                                        @else
                                            @if ($fakturItem || $trx->faktur_no)
                                                <div>Faktur: <strong>{{ $fakturItem?->faktur_no ?: $trx->faktur_no }}</strong></div>
                                            @endif
                                            @if ($trx->surat_jalan_no)
                                                <div>SJ: {{ $trx->surat_jalan_no }}</div>
                                            @endif
                                            @if (!$fakturItem && !$trx->faktur_no && !$trx->surat_jalan_no)
                                                <span style="color: #a1a1aa;">-</span>
                                            @endif
                                        @endif
                                    </td>
                                    <td style="text-align: right; font-weight: 700; font-variant-numeric: tabular-nums; white-space: nowrap;">
                                        Rp {{ number_format((float) $trx->total_tagihan, 0, ',', '.') }}
                                    </td>
                                    <td style="text-align: center;">
                                        @if ($isDirect || $isBp || ($fakturItem && $fakturItem->status_pembayaran === 'LUNAS'))
                                            <span class="exl-badge emerald">Lunas</span>
                                        @elseif ($fakturItem && $fakturItem->status_pembayaran === 'TAK_TERTAGIH')
                                            <span class="exl-badge red">Tak Tertagih</span>
                                        @elseif ($fakturItem && (float) $fakturItem->sisa_piutang > 0)
                                            <span class="exl-badge amber">Piutang</span>
                                        @else
                                            <span class="exl-badge zinc">Belum Ditagih</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" style="text-align: center; padding: 2.75rem 1rem; color: #a1a1aa;">Tidak ada transaksi yang sesuai dengan kriteria filter.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @include('penjualan.partials.pagination-modern', ['paginator' => $transactions, 'unit' => 'transaksi'])
            @endif
        </div>
    </div>
</div>

<script>
    window.lapChartData = {
        trend: @json($trendChart),
        channels: {
            po: {{ (float) ($metrics['po_omzet'] ?? 0) }},
            direct: {{ (float) ($metrics['direct_omzet'] ?? 0) }},
            bp: {{ (float) ($metrics['bp_omzet'] ?? 0) }}
        },
        palette: {
            po: '#2b5b84',
            direct: '#4e7a6b',
            bp: '#b8864b'
        }
    };
    if (typeof window.bootLaporanPenjualanPage === 'function') {
        window.bootLaporanPenjualanPage();
    }

    (function () {
        const MONTHS_ID = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
        const MONTHS_SHORT = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
        let calView = 'DAYS';
        let draftFrom = @json($dateInfo['preset'] === 'all' ? '' : $dateInfo['start_date']);
        let draftTo = @json($dateInfo['preset'] === 'all' ? '' : $dateInfo['end_date']);
        let calYear = new Date().getFullYear();
        let calMonth = new Date().getMonth();

        function fmtIso(d) {
            return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
        }
        function fmtId(iso) {
            if (!iso || iso.length < 10) return '';
            const [y, m, d] = iso.split('-');
            return `${parseInt(d, 10)} ${MONTHS_SHORT[parseInt(m, 10) - 1]} ${y}`;
        }
        function updateSummary() {
            const el = document.getElementById('exlDpSummary');
            if (!el) return;
            if (draftFrom && draftTo) el.textContent = draftFrom === draftTo ? fmtId(draftFrom) : `${fmtId(draftFrom)} – ${fmtId(draftTo)}`;
            else if (draftFrom) el.textContent = `${fmtId(draftFrom)} – pilih akhir`;
        }
        function renderCal() {
            const titleEl = document.getElementById('exlCalTitle');
            const wkEl = document.getElementById('exlCalWeekdays');
            const daysEl = document.getElementById('exlCalDays');
            if (!daysEl) return;

            if (calView === 'MONTHS') {
                if (titleEl) titleEl.textContent = String(calYear);
                if (wkEl) wkEl.style.display = 'none';
                daysEl.className = 'exl-dp-grid-12';
                daysEl.innerHTML = MONTHS_SHORT.map((m, i) => `<button type="button" class="exl-dp-cell-lg ${i === calMonth ? 'is-current' : ''}" onclick="selectExlCalMonth(${i})">${m}</button>`).join('');
                return;
            }
            if (calView === 'YEARS') {
                const sY = Math.floor(calYear / 12) * 12;
                if (titleEl) titleEl.textContent = `${sY} – ${sY + 11}`;
                if (wkEl) wkEl.style.display = 'none';
                daysEl.className = 'exl-dp-grid-12';
                let h = '';
                for (let y = sY; y <= sY + 11; y++) {
                    h += `<button type="button" class="exl-dp-cell-lg ${y === calYear ? 'is-current' : ''}" onclick="selectExlCalYear(${y})">${y}</button>`;
                }
                daysEl.innerHTML = h;
                return;
            }

            if (titleEl) titleEl.textContent = `${MONTHS_ID[calMonth]} ${calYear}`;
            if (wkEl) wkEl.style.display = 'grid';
            daysEl.className = 'exl-dp-days';

            const todayIso = fmtIso(new Date());
            const firstDow = new Date(calYear, calMonth, 1).getDay();
            const daysInMonth = new Date(calYear, calMonth + 1, 0).getDate();
            const prevDays = new Date(calYear, calMonth, 0).getDate();
            const effTo = draftTo || draftFrom;

            const cell = (iso, num, outside) => {
                const c = ['exl-dp-day'];
                if (outside) c.push('is-outside');
                if (iso === todayIso) c.push('is-today');
                if (draftFrom && effTo) {
                    if (iso === draftFrom) c.push('is-start');
                    if (iso === effTo) c.push('is-end');
                    if (iso > draftFrom && iso < effTo) c.push('in-range');
                }
                return `<button type="button" class="${c.join(' ')}" onclick="pickExlDay('${iso}')">${num}</button>`;
            };

            let html = '';
            for (let i = firstDow - 1; i >= 0; i--) {
                const d = prevDays - i;
                html += cell(fmtIso(new Date(calYear, calMonth - 1, d)), d, true);
            }
            for (let d = 1; d <= daysInMonth; d++) {
                html += cell(fmtIso(new Date(calYear, calMonth, d)), d, false);
            }
            const trailing = (7 - ((firstDow + daysInMonth) % 7)) % 7;
            for (let d = 1; d <= trailing; d++) {
                html += cell(fmtIso(new Date(calYear, calMonth + 1, d)), d, true);
            }
            daysEl.innerHTML = html;
            updateSummary();
        }

        window.toggleExlDp = function (e) {
            if (e) e.stopPropagation();
            const pop = document.getElementById('exlDpPopover');
            if (!pop) return;
            if (!pop.classList.contains('open')) {
                calView = 'DAYS';
                const focus = draftTo || draftFrom;
                if (focus && focus.length >= 10) {
                    calYear = parseInt(focus.slice(0, 4), 10);
                    calMonth = parseInt(focus.slice(5, 7), 10) - 1;
                } else {
                    const n = new Date();
                    calYear = n.getFullYear();
                    calMonth = n.getMonth();
                }
                renderCal();
            }
            pop.classList.toggle('open');
        };
        window.cycleExlCalView = function () { calView = calView === 'DAYS' ? 'MONTHS' : (calView === 'MONTHS' ? 'YEARS' : 'DAYS'); renderCal(); };
        window.selectExlCalMonth = function (m) { calMonth = m; calView = 'DAYS'; renderCal(); };
        window.selectExlCalYear = function (y) { calYear = y; calView = 'MONTHS'; renderCal(); };
        window.shiftExlCalNav = function (delta) {
            if (calView === 'MONTHS') calYear += delta;
            else if (calView === 'YEARS') calYear += delta * 12;
            else {
                calMonth += delta;
                if (calMonth < 0) { calMonth = 11; calYear--; }
                else if (calMonth > 11) { calMonth = 0; calYear++; }
            }
            renderCal();
        };
        window.pickExlDay = function (iso) {
            if (!draftFrom || (draftFrom && draftTo)) {
                draftFrom = iso;
                draftTo = '';
            } else if (iso < draftFrom) {
                draftTo = draftFrom;
                draftFrom = iso;
            } else {
                draftTo = iso;
            }
            document.querySelectorAll('#exlDpPopover .exl-dp-preset').forEach(b => b.classList.remove('active'));
            renderCal();
        };
        window.applyExlPreset = function (presetVal) {
            document.getElementById('filterPreset').value = presetVal;
            document.getElementById('lapStartDate').value = '';
            document.getElementById('lapEndDate').value = '';
            document.getElementById('lapGlobalScopeForm').submit();
        };
        window.commitExlDate = function () {
            if (!draftFrom) {
                document.getElementById('exlDpPopover')?.classList.remove('open');
                return;
            }
            document.getElementById('filterPreset').value = 'custom';
            document.getElementById('lapStartDate').value = draftFrom;
            document.getElementById('lapEndDate').value = draftTo || draftFrom;
            document.getElementById('lapGlobalScopeForm').submit();
        };
        document.addEventListener('click', function () {
            document.getElementById('exlDpPopover')?.classList.remove('open');
        });
    })();
</script>
<script src="{{ asset('js/penjualan/laporan/laporan-index.js') }}?v={{ filemtime(public_path('js/penjualan/laporan/laporan-index.js')) }}"></script>
@endsection

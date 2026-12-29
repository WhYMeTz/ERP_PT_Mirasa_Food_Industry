@extends('layouts.executive')

@section('title', 'Hasil Produksi - Portal Pimpinan')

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
    @media (max-width: 1100px) {
        .hp-kpi-row { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    @media (max-width: 640px) {
        .hp-kpi-row { grid-template-columns: 1fr; }
    }
    /* OPEN-CANVAS EXECUTIVE HEADER (SELARAS LAPORAN HPP & LAPORAN PENJUALAN) */
    .hp-exec-header {
        background: transparent;
        border: none;
        border-radius: 0;
        margin-bottom: 1.15rem;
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
    .hp-exec-header .hp-pabrik-switch {
        display: inline-flex;
        align-items: center;
        background: #f4f4f5;
        border: 1px solid #e4e4e7;
        border-radius: 10px;
        padding: 3px;
        gap: 2px;
        overflow: hidden;
    }
    .hp-exec-header .hp-pabrik-btn {
        display: inline-flex;
        align-items: center;
        color: #71717a;
        height: 28px;
        padding: 0 0.85rem;
        border-radius: 7px;
        font-size: 0.76rem;
        font-weight: 600;
        border-right: none;
        text-decoration: none;
        transition: all 0.15s ease;
    }
    .hp-exec-header .hp-pabrik-btn:hover {
        color: #18181b;
        background: transparent;
    }
    .hp-exec-header .hp-pabrik-btn.active {
        background: #ffffff;
        color: #18181b;
        font-weight: 700;
        box-shadow: 0 1px 2px rgba(0, 0, 0, 0.08);
    }
    .hp-exec-header .hp-dp-trigger {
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
    .hp-exec-header .hp-dp-trigger:hover {
        background: #fafafa;
        border-color: #d4d4d8;
    }
    .hp-exec-header .hp-dp-trigger.is-active {
        background: #ffffff;
        border-color: #e4e4e7;
        color: #18181b;
    }
    .hp-exec-header-tabs {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 0;
        margin-top: 0.95rem;
        border-top: none;
        background: transparent;
        border-radius: 0;
    }
    .hp-seg-track {
        display: inline-flex;
        align-items: center;
        gap: 3px;
        background: #f4f4f5;
        border: 1px solid #e4e4e7;
        padding: 3px;
        border-radius: 10px;
    }
    .hp-utab {
        position: relative;
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
        padding: 0.38rem 0.85rem;
        border-radius: 7px;
        font-size: 0.79rem;
        font-weight: 600;
        color: #71717a;
        text-decoration: none;
        border-bottom: none;
        margin-bottom: 0;
        transition: all 0.15s ease;
        white-space: nowrap;
    }
    .hp-utab:hover { color: #18181b; }
    .hp-utab.active {
        background: #ffffff;
        color: #18181b;
        font-weight: 700;
        box-shadow: 0 1px 2px rgba(0, 0, 0, 0.06);
    }
    .hp-utab-badge {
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
    .hp-utab.active .hp-utab-badge {
        background: #18181b;
        color: #ffffff;
    }
    .hp-kpi-row .macos-kpi-card {
        border-radius: 16px;
        border-color: #e4e4e7;
    }
    .hp-top-search {
        position: relative;
        width: 245px;
        max-width: 100%;
    }
    .hp-top-search svg {
        position: absolute;
        left: 0.7rem;
        top: 50%;
        transform: translateY(-50%);
        pointer-events: none;
    }
    .hp-top-search input {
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
    .hp-top-search input:focus {
        border-color: #0f172a;
        box-shadow: 0 0 0 3px rgba(15, 23, 42, 0.06);
    }
    .hp-toolbar-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        flex-wrap: wrap;
        margin-top: 0.25rem;
        margin-bottom: 1.05rem;
    }
    .hp-controls-right {
        display: flex;
        align-items: center;
        gap: 0.6rem;
        flex-wrap: wrap;
    }
    .hp-pabrik-switch {
        display: inline-flex;
        align-items: center;
        background: #f1f5f9;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        padding: 3px;
        gap: 3px;
    }
    .hp-pabrik-btn {
        height: 28px;
        padding: 0 0.75rem;
        border-radius: 6px;
        font-size: 0.78rem;
        font-weight: 600;
        color: #475569;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        transition: all 0.15s ease;
        white-space: nowrap;
    }
    .hp-pabrik-btn:hover {
        color: #0f172a;
        background: rgba(255, 255, 255, 0.7);
    }
    .hp-pabrik-btn.active {
        background: #0f172a;
        color: #ffffff;
        font-weight: 700;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.12);
    }
    .hp-process-tabs {
        display: flex;
        align-items: center;
        gap: 0.45rem;
    }
    .hp-tab-btn {
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
        padding: 0.44rem 0.9rem;
        border-radius: 8px;
        border: 1px solid #e2e8f0;
        background: #ffffff;
        color: #475569;
        font-size: 0.8125rem;
        font-weight: 600;
        text-decoration: none;
        transition: all 0.15s ease;
    }
    .hp-tab-btn:hover {
        border-color: #cbd5e1;
        color: #0f172a;
        background: #f8fafc;
    }
    .hp-tab-btn.active {
        background: #0f172a;
        border-color: #0f172a;
        color: #ffffff;
        font-weight: 700;
    }
    .hp-tab-count {
        font-size: 0.7rem;
        font-weight: 700;
        padding: 0.08rem 0.45rem;
        border-radius: 9999px;
        background: #f1f5f9;
        color: #475569;
    }
    .hp-tab-btn.active .hp-tab-count {
        background: rgba(255, 255, 255, 0.18);
        color: #ffffff;
    }
    .hp-charts-grid {
        display: grid;
        grid-template-columns: minmax(0, 1.55fr) minmax(0, 1fr);
        gap: 1rem;
        margin-bottom: 1.25rem;
    }
    @media (max-width: 1024px) {
        .hp-charts-grid {
            grid-template-columns: 1fr;
        }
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
    }
    .hp-donut-center-val {
        font-size: 0.95rem;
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
        gap: 0.44rem;
    }
    .hp-donut-more-btn {
        display: inline-flex;
        align-items: center;
        gap: 0.3rem;
        margin-top: 0.15rem;
        padding: 0.22rem 0;
        border: none;
        background: transparent;
        color: #0284c7;
        font-size: 0.74rem;
        font-weight: 600;
        cursor: pointer;
        width: fit-content;
    }
    .hp-donut-more-btn:hover { text-decoration: underline; }
    .hp-card-link-btn {
        border: 1px solid #e2e8f0;
        background: #f8fafc;
        color: #334155;
        border-radius: 6px;
        padding: 0.2rem 0.55rem;
        font-size: 0.72rem;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.14s ease;
    }
    .hp-card-link-btn:hover {
        background: #0f172a;
        border-color: #0f172a;
        color: #ffffff;
    }

    /* Clean Odoo-style Breakdown Dialog */
    .hp-bd-overlay {
        display: none;
        position: fixed;
        inset: 0;
        background: rgba(15, 23, 42, 0.48);
        z-index: 9999;
        align-items: center;
        justify-content: center;
        padding: 1.25rem;
    }
    .hp-bd-dialog {
        background: #ffffff;
        border: 1px solid #d1d5db;
        border-radius: 8px;
        width: 100%;
        max-width: 580px;
        max-height: 84vh;
        display: flex;
        flex-direction: column;
        box-shadow: 0 20px 40px rgba(15, 23, 42, 0.18);
        overflow: hidden;
    }
    .hp-bd-head {
        background: #ffffff;
        border-bottom: 1px solid #e5e7eb;
        padding: 1rem 1.25rem;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
    }
    .hp-bd-title {
        font-size: 0.98rem;
        font-weight: 700;
        color: #111827;
        line-height: 1.25;
    }
    .hp-bd-sub {
        font-size: 0.76rem;
        color: #6b7280;
        margin-top: 0.15rem;
    }
    .hp-bd-close {
        width: 28px;
        height: 28px;
        border-radius: 6px;
        border: 1px solid #e5e7eb;
        background: #ffffff;
        color: #6b7280;
        font-size: 1.1rem;
        line-height: 1;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
    }
    .hp-bd-close:hover { background: #f3f4f6; color: #111827; }
    .hp-bd-toolbar {
        padding: 0.7rem 1.25rem;
        border-bottom: 1px solid #e5e7eb;
        background: #f9fafb;
    }
    .hp-bd-search-wrap { position: relative; }
    .hp-bd-search-wrap svg {
        position: absolute;
        left: 0.7rem;
        top: 50%;
        transform: translateY(-50%);
        pointer-events: none;
    }
    .hp-bd-search-input {
        width: 100%;
        box-sizing: border-box;
        height: 34px;
        padding: 0 0.75rem 0 2.1rem;
        border-radius: 6px;
        border: 1px solid #d1d5db;
        background: #ffffff;
        color: #111827;
        font-size: 0.8rem;
        outline: none;
    }
    .hp-bd-search-input:focus { border-color: #111827; }
    .hp-bd-table-wrap {
        overflow-y: auto;
        flex: 1;
    }
    .hp-bd-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 0.8125rem;
    }
    .hp-bd-table thead th {
        position: sticky;
        top: 0;
        background: #f8fafc;
        color: #64748b;
        font-size: 0.69rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        padding: 0.65rem 0.75rem;
        border-bottom: 1px solid #e5e7eb;
        z-index: 1;
    }
    .hp-bd-table thead th:first-child,
    .hp-bd-table tbody td:first-child,
    .hp-bd-table tfoot td:first-child { padding-left: 1.25rem; }
    .hp-bd-table thead th:last-child,
    .hp-bd-table tbody td:last-child,
    .hp-bd-table tfoot td:last-child { padding-right: 1.25rem; }
    .hp-bd-table tbody td {
        padding: 0.68rem 0.75rem;
        border-bottom: 1px solid #f1f5f9;
        color: #111827;
        vertical-align: middle;
    }
    .hp-bd-table tbody tr:hover td { background: #f8fafc; }
    .hp-bd-table tfoot td {
        padding: 0.75rem 0.75rem;
        background: #f8fafc;
        border-top: 1.5px solid #e2e8f0;
        font-weight: 700;
        color: #111827;
    }
    .hp-bd-name-cell {
        display: flex;
        align-items: center;
        gap: 0.55rem;
        font-weight: 500;
    }
    .hp-bd-dot {
        width: 8px;
        height: 8px;
        border-radius: 9999px;
        flex-shrink: 0;
    }
    .hp-bd-foot {
        padding: 0.75rem 1.25rem;
        border-top: 1px solid #e5e7eb;
        background: #ffffff;
        display: flex;
        align-items: center;
        justify-content: flex-end;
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
    }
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
    }
    .hp-table-clean tbody td {
        padding: 0.82rem 0.9rem !important;
        vertical-align: middle !important;
        border-bottom: 1px solid #f1f5f9 !important;
        font-size: 0.82rem;
    }
    .hp-table-clean tbody tr:hover td {
        background: #f8fafc;
    }
    .hp-doc-link {
        font-weight: 700;
        color: #0284c7;
        text-decoration: none;
    }
    .hp-doc-link:hover { text-decoration: underline; }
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
        outline: none;
    }
    .hp-page-size:focus { border-color: #0f172a; }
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
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        transition: all 0.12s ease;
    }
    .hp-pg-btn:hover:not(:disabled) {
        border-color: #cbd5e1;
        background: #f1f5f9;
        color: #0f172a;
    }
    .hp-pg-btn.active {
        background: #0f172a;
        border-color: #0f172a;
        color: #ffffff;
        font-weight: 700;
    }
    .hp-pg-btn:disabled {
        opacity: 0.42;
        cursor: not-allowed;
    }
    .hp-pg-dots {
        padding: 0 0.25rem;
        color: #94a3b8;
        font-size: 0.78rem;
        user-select: none;
    }

    /* 2-Panel ERP Date Range Picker */
    .hp-dp-wrap { position: relative; display: inline-flex; }
    .hp-dp-trigger {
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
    .hp-dp-trigger:hover { border-color: #cbd5e1; background: #f8fafc; }
    .hp-dp-trigger.is-active { border-color: #0f172a; background: #f8fafc; color: #0f172a; font-weight: 600; }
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
        transition: all 0.12s ease;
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
        transition: background 0.12s ease;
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
    $fmtNum = fn ($v, $dec = 2) => rtrim(rtrim(number_format((float) $v, $dec, ',', '.'), '0'), ',') ?: '0';
    $pabrikLabel = $selectedPerusahaan->gudang_nm ?? $pabrik;
    $baseParams = [
        'pabrik'    => $pabrik,
        'preset'    => $preset,
        'date_from' => $dateFrom,
        'date_to'   => $dateTo,
    ];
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
@endphp

<div class="macos-dashboard-container">

    {{-- OPEN-CANVAS EXECUTIVE HEADER (SELARAS LAPORAN HPP & LAPORAN PENJUALAN) --}}
    <div class="hp-exec-header">
        <div class="hp-exec-header-top">
            <div class="hp-header-left">
                <div class="hp-kicker">
                    <span class="hp-kicker-dot"></span>
                    <span>Monitoring &amp; Audit &bull; {{ $pabrikLabel }}</span>
                </div>
                <div class="hp-title-row">
                    <h1 class="hp-title">Hasil Produksi</h1>
                    <span class="hp-period-pill">{{ $periodText }}</span>
                </div>
            </div>

            <div class="hp-controls-right">
                {{-- Switcher Perusahaan Dinamis dari Master Perusahaan --}}
                <select aria-label="Pilih Perusahaan" onchange="window.location.href = this.value"
                        style="height:38px; padding:0 12px; border:1px solid #e4e4e7; border-radius:10px; background:#fff; font-size:13px; font-weight:700; cursor:pointer;">
                    @foreach ($perusahaans as $pr)
                        @php $code = strtoupper((string) $pr->gudang_cd); @endphp
                        <option value="{{ route('gudang.po.approval_center.hasil_produksi', array_merge($baseParams, ['pabrik' => $code, 'tab' => $tab])) }}"
                                @selected($pabrik === $code)>
                            {{ $pr->gudang_nm }} ({{ $code }})
                        </option>
                    @endforeach
                </select>

                {{-- Form Filter Tanggal 2-Panel --}}
                <form id="hpDateForm" method="GET" action="{{ route('gudang.po.approval_center.hasil_produksi') }}" style="margin: 0;">
                    <input type="hidden" name="pabrik" value="{{ $pabrik }}">
                    <input type="hidden" name="tab" value="{{ $tab }}">
                    <input type="hidden" name="preset" id="hpPresetInput" value="{{ $preset }}">
                    <input type="hidden" name="date_from" id="hpDateFromInput" value="{{ $dateFrom }}">
                    <input type="hidden" name="date_to" id="hpDateToInput" value="{{ $dateTo }}">

                    <div class="hp-dp-wrap" id="hpDpWrap">
                        <button type="button" id="hpDpTrigger" class="hp-dp-trigger {{ $preset !== 'ALL' ? 'is-active' : '' }}" onclick="toggleHpDp(event)">
                            <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                                <line x1="16" y1="2" x2="16" y2="6"></line>
                                <line x1="8" y1="2" x2="8" y2="6"></line>
                                <line x1="3" y1="10" x2="21" y2="10"></line>
                            </svg>
                            <span>{{ $periodText }}</span>
                        </button>

                        <div id="hpDpPopover" class="hp-dp-popover" onclick="event.stopPropagation()">
                            <div class="hp-dp-body">
                                <div class="hp-dp-sidebar">
                                    <button type="button" class="hp-dp-preset {{ $preset === 'ALL' ? 'active' : '' }}" onclick="applyHpPreset('ALL')">Semua Tanggal</button>
                                    <button type="button" class="hp-dp-preset {{ $preset === 'TODAY' ? 'active' : '' }}" onclick="applyHpPreset('TODAY')">Hari Ini</button>
                                    <button type="button" class="hp-dp-preset {{ $preset === '7D' ? 'active' : '' }}" onclick="applyHpPreset('7D')">7 Hari Terakhir</button>
                                    <button type="button" class="hp-dp-preset {{ $preset === '30D' ? 'active' : '' }}" onclick="applyHpPreset('30D')">30 Hari Terakhir</button>
                                    <button type="button" class="hp-dp-preset {{ $preset === 'MONTH' ? 'active' : '' }}" onclick="applyHpPreset('MONTH')">Bulan Ini</button>
                                    <button type="button" class="hp-dp-preset {{ $preset === 'LAST_MONTH' ? 'active' : '' }}" onclick="applyHpPreset('LAST_MONTH')">Bulan Lalu</button>
                                </div>
                                <div class="hp-dp-calendar">
                                    <div class="hp-dp-cal-head">
                                        <button type="button" class="hp-dp-nav-btn" onclick="shiftHpCalNav(-1)" title="Sebelumnya">&lsaquo;</button>
                                        <button type="button" id="hpCalTitle" class="hp-dp-cal-title" onclick="cycleHpCalView()" title="Klik untuk pilih bulan / tahun">-</button>
                                        <button type="button" class="hp-dp-nav-btn" onclick="shiftHpCalNav(1)" title="Berikutnya">&rsaquo;</button>
                                    </div>
                                    <div id="hpCalWeekdays" class="hp-dp-weekdays">
                                        <span>Min</span><span>Sen</span><span>Sel</span><span>Rab</span><span>Kam</span><span>Jum</span><span>Sab</span>
                                    </div>
                                    <div id="hpCalDays" class="hp-dp-days"></div>
                                </div>
                            </div>
                            <div class="hp-dp-footer">
                                <span id="hpDpSummary" class="hp-dp-summary">{{ $periodText }}</span>
                                <div style="display: flex; align-items: center; gap: 0.45rem;">
                                    <button type="button" onclick="applyHpPreset('MONTH')" style="background: none; border: none; color: #64748b; font-size: 0.76rem; font-weight: 600; cursor: pointer; padding: 0.25rem 0.4rem;">Bulan Ini</button>
                                    <button type="button" onclick="commitHpDate()" style="padding: 0.36rem 0.85rem; border-radius: 6px; border: 1px solid #0f172a; background: #0f172a; color: #ffffff; font-size: 0.76rem; font-weight: 700; cursor: pointer;">Terapkan</button>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <div class="hp-exec-header-tabs">
            <div class="hp-seg-track" role="tablist">
                <a href="{{ route('gudang.po.approval_center.hasil_produksi', array_merge($baseParams, ['tab' => 'wip'])) }}"
                   class="hp-utab {{ $tab === 'wip' ? 'active' : '' }}">
                    <span>Produksi Olahan (WIP)</span>
                    <span class="hp-utab-badge">{{ $wipKpi['total_batch'] }}</span>
                </a>
                <a href="{{ route('gudang.po.approval_center.hasil_produksi', array_merge($baseParams, ['tab' => 'fg'])) }}"
                   class="hp-utab {{ $tab === 'fg' ? 'active' : '' }}">
                    <span>Pengemasan Jadi (FG)</span>
                    <span class="hp-utab-badge">{{ $fgKpi['total_batch'] }}</span>
                </a>
                <a href="{{ route('gudang.po.approval_center.hasil_produksi', array_merge($baseParams, ['tab' => 'rework'])) }}"
                   class="hp-utab {{ $tab === 'rework' ? 'active' : '' }}">
                    <span>Sortir Ulang (KW 2)</span>
                    <span class="hp-utab-badge">{{ $reworkKpi['total_batch'] ?? 0 }}</span>
                </a>
            </div>
        </div>
    </div>

    @if ($tab === 'wip')
        {{-- LAPIS 1: 4 KARTU KPI WIP --}}
        <div class="hp-kpi-row">
            <div class="macos-kpi-card">
                <div class="kpi-top-row">
                    <span class="kpi-label">Total Output WIP</span>
                    <span class="kpi-chip neutral">{{ $pabrik }}</span>
                </div>
                <div class="kpi-value-big" style="color: #0f172a;">
                    {{ $fmtNum($wipKpi['total_output_kg']) }} <span style="font-size: 0.95rem; font-weight: 600; color: #71717a;">Kg</span>
                </div>
                <div class="kpi-sub-text">
                    <span>
                        Input bahan: {{ $fmtNum($wipKpi['total_input_kg']) }} Kg
                        @if (($wipKpi['total_kw2_kg'] ?? 0) > 0)
                            &bull; <strong style="color: #b45309;">KW 2: {{ $fmtNum($wipKpi['total_kw2_kg']) }} Kg</strong>
                        @endif
                    </span>
                </div>
            </div>

            <div class="macos-kpi-card">
                <div class="kpi-top-row">
                    <span class="kpi-label">Rata-rata Rendemen</span>
                    <span class="kpi-chip {{ $wipKpi['avg_rendemen'] >= 42 ? 'green' : ($wipKpi['avg_rendemen'] > 0 ? 'amber' : 'neutral') }}">
                        {{ $wipKpi['avg_rendemen'] >= 42 ? 'Optimal' : ($wipKpi['avg_rendemen'] > 0 ? 'Pantau' : 'Belum Ada') }}
                    </span>
                </div>
                <div class="kpi-value-big" style="color: #0f172a;">
                    {{ $fmtNum($wipKpi['avg_rendemen']) }}<span style="font-size: 1rem; font-weight: 600; color: #71717a;">%</span>
                </div>
                <div class="kpi-sub-text">
                    <span>Rasio output terhadap input bahan</span>
                </div>
            </div>

            <div class="macos-kpi-card">
                <div class="kpi-top-row">
                    <span class="kpi-label">Total Berko / Susut</span>
                    <span class="kpi-chip neutral">{{ $fmtNum($wipKpi['berko_persen']) }}%</span>
                </div>
                <div class="kpi-value-big" style="color: #0f172a;">
                    {{ $fmtNum($wipKpi['total_berko_kg']) }} <span style="font-size: 0.95rem; font-weight: 600; color: #71717a;">Kg</span>
                </div>
                <div class="kpi-sub-text">
                    <span>Porsi berko dari total output WIP</span>
                </div>
            </div>

            <div class="macos-kpi-card">
                <div class="kpi-top-row">
                    <span class="kpi-label">Batch Produksi</span>
                    <span class="kpi-chip green">{{ $wipKpi['verified_count'] }}/{{ $wipKpi['total_batch'] }} Verif</span>
                </div>
                <div class="kpi-value-big" style="color: #0f172a;">
                    {{ $wipKpi['total_batch'] }} <span style="font-size: 0.95rem; font-weight: 600; color: #71717a;">Batch</span>
                </div>
                <div class="kpi-sub-text">
                    <span>Dokumen produksi periode terpilih</span>
                </div>
            </div>
        </div>

        {{-- LAPIS 2: 2 GRAFIK WIP --}}
        <div class="hp-charts-grid">
            <div class="hp-chart-card">
                @php
                    $wipTrendCount = count($wipTrendChart['output']);
                    $wipAvgDay = $wipTrendCount > 0 ? array_sum($wipTrendChart['output']) / $wipTrendCount : 0;
                    $wipMaxVal = $wipTrendCount > 0 ? max($wipTrendChart['output']) : 0;
                    $wipMaxIdx = $wipTrendCount > 0 ? array_search($wipMaxVal, $wipTrendChart['output'], true) : false;
                    $wipMaxLbl = ($wipMaxIdx !== false && isset($wipTrendChart['labels'][$wipMaxIdx])) ? $wipTrendChart['labels'][$wipMaxIdx] : '-';
                @endphp
                <div class="hp-chart-head">
                    <div>
                        <div class="hp-chart-title">Tren Output Produksi WIP (Kg) <span style="font-size: 0.7rem; font-weight: 600; color: #64748b; background: #f1f5f9; padding: 0.12rem 0.45rem; border-radius: 5px; margin-left: 0.35rem; vertical-align: middle;">{{ $wipTrendChart['mode_badge'] }}</span></div>
                        <div class="hp-chart-sub">
                            @if ($wipTrendCount > 0)
                                Rata-rata <strong>{{ $fmtNum($wipAvgDay, 1) }} Kg/{{ $wipTrendChart['unit_label'] }}</strong> ({{ $wipTrendCount }} {{ $wipTrendChart['unit_short'] }}) &bull; Tertinggi <strong>{{ $fmtNum($wipMaxVal, 1) }} Kg</strong> ({{ $wipMaxLbl }})
                            @else
                                Per tanggal produksi &bull; {{ $pabrik }}
                            @endif
                        </div>
                    </div>
                    @if ($wipTrendCount > 0)
                        <div class="hp-chart-switch" id="hpWipTrendSwitch">
                            <button type="button" class="hp-chart-sw-btn active" data-mode="ALL" onclick="setHpWipTrendMode('ALL', this)">Semua</button>
                            <button type="button" class="hp-chart-sw-btn" data-mode="WIP" onclick="setHpWipTrendMode('WIP', this)">
                                <span class="hp-sw-dot" style="background: #2b5b84;"></span>Output WIP
                            </button>
                            <button type="button" class="hp-chart-sw-btn" data-mode="BERKO" onclick="setHpWipTrendMode('BERKO', this)">
                                <span class="hp-sw-dot" style="background: #b8864b;"></span>Berko
                            </button>
                        </div>
                    @endif
                </div>
                @if ($wipTrendCount > 0)
                    <div class="hp-chart-canvas-wrap"><canvas id="hpChartTrend"></canvas></div>
                @else
                    <div class="hp-chart-empty">Belum ada data produksi WIP pada periode ini.</div>
                @endif
            </div>

            <div class="hp-chart-card">
                @php
                    $wipTotalItems = count($wipLiniChart['labels']);
                    $wipMaxLegend = 6;
                @endphp
                <div class="hp-chart-head">
                    <div>
                        <div class="hp-chart-title">Komposisi Varian Output (Kg)</div>
                        <div class="hp-chart-sub">{{ $wipTotalItems }} varian riil periode ini</div>
                    </div>
                    @if ($wipTotalItems > 0)
                        <button type="button" class="hp-card-link-btn" onclick="openHpBreakdownModal()">Lihat Semua ({{ $wipTotalItems }})</button>
                    @endif
                </div>
                @if ($wipTotalItems > 0)
                    @php
                        $wipSliceColors = ['#2b5b84', '#2e7d75', '#64748b', '#b8864b', '#6d6a94', '#4f7a65', '#8c6d5a', '#4b6584', '#7a8b99', '#94a3b8'];
                        $wipDonutTotal = array_sum($wipLiniChart['values']);
                    @endphp
                    <div class="hp-donut-layout">
                        <div class="hp-donut-box">
                            <canvas id="hpChartBreakdown"></canvas>
                            <div class="hp-donut-center">
                                <div class="hp-donut-center-val">{{ $fmtNum($wipDonutTotal, 1) }}</div>
                                <div class="hp-donut-center-lbl">Total Kg</div>
                            </div>
                        </div>
                        <div class="hp-donut-legend">
                            @foreach (array_slice($wipLiniChart['labels'], 0, $wipMaxLegend) as $idx => $lbl)
                                @php
                                    $val = (float) ($wipLiniChart['values'][$idx] ?? 0);
                                    $pct = $wipDonutTotal > 0 ? round(($val / $wipDonutTotal) * 100, 1) : 0;
                                    $col = $wipSliceColors[$idx % count($wipSliceColors)];
                                @endphp
                                <div class="hp-donut-row" title="{{ $lbl }}">
                                    <div class="hp-donut-name">
                                        <span class="hp-donut-dot" style="background: {{ $col }};"></span>
                                        <span>{{ $lbl }}</span>
                                    </div>
                                    <div class="hp-donut-val">
                                        {{ $fmtNum($val, 1) }} Kg<span class="hp-donut-pct">({{ $fmtNum($pct, 1) }}%)</span>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @else
                    <div class="hp-chart-empty">Belum ada data komposisi varian.</div>
                @endif
            </div>
        </div>

        {{-- LAPIS 3: TABEL RINGKASAN WIP (READ-ONLY) --}}
        <div class="macos-content-section">
            <div class="your-file-toolbar" style="margin-bottom: 0.85rem;">
                <div>
                    <div style="font-size: 0.95rem; font-weight: 700; color: #0f172a;">Ringkasan Batch Produksi WIP</div>
                </div>
                <div class="file-toolbar-right-actions">
                    <div class="hp-top-search">
                        <svg width="14" height="14" fill="none" stroke="#64748b" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                        <input type="text" id="hpSearchInput" placeholder="Cari dokumen, lini, batch..." oninput="filterHpTable()">
                    </div>
                    <select id="hpLiniFilter" class="hp-select" onchange="filterHpTable()">
                        <option value="ALL">Semua Lini</option>
                        @foreach ($wipLiniList as $ln)
                            <option value="{{ strtoupper($ln) }}">{{ $ln }}</option>
                        @endforeach
                    </select>
                    <select id="hpVerifFilter" class="hp-select" onchange="filterHpTable()">
                        <option value="ALL">Semua Status</option>
                        <option value="TERVERIFIKASI">Terverifikasi</option>
                        <option value="MENUNGGU">Menunggu Gudang</option>
                        <option value="REVISI">Perlu Cek Ulang</option>
                    </select>
                </div>
            </div>

            <div class="file-table-container" style="overflow-x: auto; border: 1px solid #e2e8f0; border-radius: 12px; background: #ffffff;">
                <table class="macos-file-table hp-table-clean">
                    <thead>
                        <tr>
                            <th style="text-align: left;">Tanggal &amp; Shift</th>
                            <th style="text-align: left;">No. Dokumen</th>
                            <th style="text-align: left;">Lini &amp; Varian Output</th>
                            <th style="text-align: right;">Input Bahan</th>
                            <th style="text-align: right;">Output WIP</th>
                            <th style="text-align: right;">Berko</th>
                            <th style="text-align: right;">Rendemen</th>
                            <th style="text-align: center;">Verifikasi</th>
                            <th style="text-align: center;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="hpTableBody">
                        @forelse ($wipRows as $r)
                            @php
                                $hay = strtolower($r['tgl_fmt'] . ' ' . $r['no'] . ' ' . $r['lini'] . ' ' . $r['shift'] . ' ' . $r['varian_summary'] . ' ' . $r['batch_no']);
                            @endphp
                            <tr class="hp-data-row"
                                data-lini="{{ strtoupper($r['lini']) }}"
                                data-verif="{{ $r['verif_status'] }}"
                                data-search="{{ $hay }}">
                                <td style="white-space: nowrap;">
                                    <div style="font-weight: 600; color: #0f172a;">{{ $r['tgl_fmt'] }}</div>
                                    <div style="font-size: 0.72rem; color: #64748b;">Shift {{ $r['shift'] }}</div>
                                </td>
                                <td style="white-space: nowrap;">
                                    <a href="{{ $r['detail_url'] }}" class="hp-doc-link">{{ $r['no'] }}</a>
                                    <div style="font-size: 0.72rem; color: #64748b;">Batch: {{ $r['batch_no'] }}</div>
                                </td>
                                <td>
                                    <div style="font-weight: 600; color: #0f172a;">{{ $r['lini'] }}</div>
                                    <div style="font-size: 0.73rem; color: #64748b;">{{ $r['varian_summary'] ?: ($r['varian_count'] . ' varian') }}</div>
                                </td>
                                <td style="text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; color: #334155;">
                                    {{ $fmtNum($r['input_kg']) }} Kg
                                </td>
                                <td style="text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; font-weight: 700; color: #0f172a;">
                                    {{ $fmtNum($r['output_kg']) }} Kg
                                    @if (($r['kw2_kg'] ?? 0) > 0)
                                        <div style="margin-top: 2px;">
                                            <span style="display: inline-block; padding: 1px 6px; border-radius: 5px; font-size: 0.67rem; font-weight: 700; background: #fffbeb; color: #b45309; border: 1px solid #fde68a;">
                                                KW 2: {{ $fmtNum($r['kw2_kg']) }} Kg
                                            </span>
                                        </div>
                                    @endif
                                </td>
                                <td style="text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; color: #475569;">
                                    {{ $fmtNum($r['berko_kg']) }} Kg
                                    <div style="font-size: 0.7rem; color: #94a3b8;">{{ $fmtNum($r['berko_persen']) }}%</div>
                                </td>
                                <td style="text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums;">
                                    <div style="font-weight: 700; color: #0f172a;">{{ $fmtNum($r['rendemen_persen']) }}%</div>
                                    @if ($r['rendemen_kulit'] !== null)
                                        <div style="font-size: 0.7rem; color: #94a3b8;">Kulit: {{ $fmtNum($r['rendemen_kulit']) }}%</div>
                                    @endif
                                </td>
                                <td style="text-align: center; white-space: nowrap;">
                                    @if ($r['verif_status'] === 'TERVERIFIKASI')
                                        <span class="hp-badge verified">Terverifikasi</span>
                                    @elseif ($r['verif_status'] === 'REVISI')
                                        <span class="hp-badge revisi">Perlu Cek Ulang</span>
                                    @else
                                        <span class="hp-badge waiting">Menunggu</span>
                                    @endif
                                </td>
                                <td style="text-align: center; white-space: nowrap;">
                                    <a href="{{ $r['detail_url'] }}" class="hp-btn-detail">Detail</a>
                                </td>
                            </tr>
                        @empty
                        @endforelse
                        <tr id="hpEmptyRow" style="{{ $wipRows->isNotEmpty() ? 'display: none;' : '' }}">
                            <td colspan="9" style="text-align: center; padding: 1.75rem; color: #64748b;">
                                Belum ada data hasil produksi WIP untuk {{ $pabrikLabel }} pada periode ini.
                            </td>
                        </tr>
                    </tbody>
                </table>
                <div id="hpPaginationBar" class="hp-pagination-bar" style="{{ $wipRows->isEmpty() ? 'display: none;' : '' }}">
                    <div class="hp-page-info">
                        <span id="hpPageSummary">-</span>
                        <label style="display: inline-flex; align-items: center; gap: 0.35rem;">
                            <span>Baris:</span>
                            <select id="hpPageSize" class="hp-page-size" onchange="changeHpPageSize(this.value)">
                                <option value="10" selected>10</option>
                                <option value="25">25</option>
                                <option value="50">50</option>
                            </select>
                        </label>
                    </div>
                    <div id="hpPageControls" class="hp-page-controls"></div>
                </div>
            </div>
        </div>
    @elseif ($tab === 'fg')
        {{-- LAPIS 1: 4 KARTU KPI FG --}}
        <div class="hp-kpi-row">
            <div class="macos-kpi-card">
                <div class="kpi-top-row">
                    <span class="kpi-label">Total Hasil Kemas</span>
                    <span class="kpi-chip neutral">{{ $pabrik }}</span>
                </div>
                <div class="kpi-value-big" style="color: #0f172a;">
                    {{ $fmtNum($fgKpi['total_karton']) }} <span style="font-size: 0.95rem; font-weight: 600; color: #71717a;">Ktn</span>
                </div>
                <div class="kpi-sub-text">
                    <span>Setara {{ $fmtNum($fgKpi['total_pcs'], 0) }} Pcs kemasan retail</span>
                </div>
            </div>

            <div class="macos-kpi-card">
                <div class="kpi-top-row">
                    <span class="kpi-label">Diterima Gudang FG</span>
                    <span class="kpi-chip green">{{ $fgKpi['verified_count'] }}/{{ $fgKpi['total_batch'] }} Verif</span>
                </div>
                <div class="kpi-value-big" style="color: #0f172a;">
                    {{ $fmtNum($fgKpi['total_terima']) }} <span style="font-size: 0.95rem; font-weight: 600; color: #71717a;">Ktn</span>
                </div>
                <div class="kpi-sub-text">
                    <span>Total fisik terverifikasi masuk gudang</span>
                </div>
            </div>

            <div class="macos-kpi-card">
                <div class="kpi-top-row">
                    <span class="kpi-label">Batch Pengemasan</span>
                    <span class="kpi-chip neutral">FG</span>
                </div>
                <div class="kpi-value-big" style="color: #0f172a;">
                    {{ $fgKpi['total_batch'] }} <span style="font-size: 0.95rem; font-weight: 600; color: #71717a;">Batch</span>
                </div>
                <div class="kpi-sub-text">
                    <span>Dokumen pengemasan periode terpilih</span>
                </div>
            </div>

            <div class="macos-kpi-card">
                <div class="kpi-top-row">
                    <span class="kpi-label">Catatan Selisih</span>
                    <span class="kpi-chip {{ $fgKpi['selisih_count'] > 0 ? 'amber' : 'green' }}">
                        {{ $fgKpi['selisih_count'] > 0 ? 'Perlu Pantau' : 'Sesuai' }}
                    </span>
                </div>
                <div class="kpi-value-big" style="color: {{ $fgKpi['selisih_count'] > 0 ? '#b45309' : '#0f172a' }};">
                    {{ $fgKpi['selisih_count'] }} <span style="font-size: 0.95rem; font-weight: 600; color: #71717a;">Batch</span>
                </div>
                <div class="kpi-sub-text">
                    <span>Batch dengan selisih setor vs gudang</span>
                </div>
            </div>
        </div>

        {{-- LAPIS 2: 2 GRAFIK FG --}}
        <div class="hp-charts-grid">
            <div class="hp-chart-card">
                @php
                    $fgTrendCount = count($fgTrendChart['karton']);
                    $fgAvgDay = $fgTrendCount > 0 ? array_sum($fgTrendChart['karton']) / $fgTrendCount : 0;
                    $fgMaxVal = $fgTrendCount > 0 ? max($fgTrendChart['karton']) : 0;
                    $fgMaxIdx = $fgTrendCount > 0 ? array_search($fgMaxVal, $fgTrendChart['karton'], true) : false;
                    $fgMaxLbl = ($fgMaxIdx !== false && isset($fgTrendChart['labels'][$fgMaxIdx])) ? $fgTrendChart['labels'][$fgMaxIdx] : '-';
                @endphp
                <div class="hp-chart-head">
                    <div>
                        <div class="hp-chart-title">Tren Hasil Pengemasan FG (Karton) <span style="font-size: 0.7rem; font-weight: 600; color: #64748b; background: #f1f5f9; padding: 0.12rem 0.45rem; border-radius: 5px; margin-left: 0.35rem; vertical-align: middle;">{{ $fgTrendChart['mode_badge'] }}</span></div>
                        <div class="hp-chart-sub">
                            @if ($fgTrendCount > 0)
                                Rata-rata <strong>{{ $fmtNum($fgAvgDay, 1) }} Ktn/{{ $fgTrendChart['unit_label'] }}</strong> ({{ $fgTrendCount }} {{ $fgTrendChart['unit_short'] }}) &bull; Tertinggi <strong>{{ $fmtNum($fgMaxVal, 0) }} Ktn</strong> ({{ $fgMaxLbl }})
                            @else
                                Per tanggal kemas &bull; {{ $pabrik }}
                            @endif
                        </div>
                    </div>
                </div>
                @if ($fgTrendCount > 0)
                    <div class="hp-chart-canvas-wrap"><canvas id="hpChartTrend"></canvas></div>
                @else
                    <div class="hp-chart-empty">Belum ada data pengemasan FG pada periode ini.</div>
                @endif
            </div>

            <div class="hp-chart-card">
                @php
                    $fgTotalItems = count($fgProdChart['labels']);
                    $fgMaxLegend = 6;
                @endphp
                <div class="hp-chart-head">
                    <div>
                        <div class="hp-chart-title">Komposisi Produk Jadi (Karton)</div>
                        <div class="hp-chart-sub">{{ $fgTotalItems }} produk riil periode ini</div>
                    </div>
                    @if ($fgTotalItems > 0)
                        <button type="button" class="hp-card-link-btn" onclick="openHpBreakdownModal()">Lihat Semua ({{ $fgTotalItems }})</button>
                    @endif
                </div>
                @if ($fgTotalItems > 0)
                    @php
                        $fgSliceColors = ['#2b5b84', '#2e7d75', '#64748b', '#b8864b', '#6d6a94', '#4f7a65', '#8c6d5a', '#4b6584', '#7a8b99', '#94a3b8'];
                        $fgDonutTotal = array_sum($fgProdChart['values']);
                    @endphp
                    <div class="hp-donut-layout">
                        <div class="hp-donut-box">
                            <canvas id="hpChartBreakdown"></canvas>
                            <div class="hp-donut-center">
                                <div class="hp-donut-center-val">{{ $fmtNum($fgDonutTotal, 0) }}</div>
                                <div class="hp-donut-center-lbl">Total Ktn</div>
                            </div>
                        </div>
                        <div class="hp-donut-legend">
                            @foreach (array_slice($fgProdChart['labels'], 0, $fgMaxLegend) as $idx => $lbl)
                                @php
                                    $val = (float) ($fgProdChart['values'][$idx] ?? 0);
                                    $pct = $fgDonutTotal > 0 ? round(($val / $fgDonutTotal) * 100, 1) : 0;
                                    $col = $fgSliceColors[$idx % count($fgSliceColors)];
                                @endphp
                                <div class="hp-donut-row" title="{{ $lbl }}">
                                    <div class="hp-donut-name">
                                        <span class="hp-donut-dot" style="background: {{ $col }};"></span>
                                        <span>{{ $lbl }}</span>
                                    </div>
                                    <div class="hp-donut-val">
                                        {{ $fmtNum($val, 0) }} Ktn<span class="hp-donut-pct">({{ $fmtNum($pct, 1) }}%)</span>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @else
                    <div class="hp-chart-empty">Belum ada data komposisi produk jadi.</div>
                @endif
            </div>
        </div>

        {{-- LAPIS 3: TABEL RINGKASAN FG (READ-ONLY) --}}
        <div class="macos-content-section">
            <div class="your-file-toolbar" style="margin-bottom: 0.85rem;">
                <div>
                    <div style="font-size: 0.95rem; font-weight: 700; color: #0f172a;">Ringkasan Batch Pengemasan FG</div>
                </div>
                <div class="file-toolbar-right-actions">
                    <div class="hp-top-search">
                        <svg width="14" height="14" fill="none" stroke="#64748b" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                        <input type="text" id="hpSearchInput" placeholder="Cari dokumen, produk, batch..." oninput="filterHpTable()">
                    </div>
                    <select id="hpVerifFilter" class="hp-select" onchange="filterHpTable()">
                        <option value="ALL">Semua Status</option>
                        <option value="TERVERIFIKASI">Terverifikasi</option>
                        <option value="MENUNGGU">Menunggu Gudang</option>
                        <option value="REVISI">Perlu Cek Ulang</option>
                    </select>
                </div>
            </div>

            <div class="file-table-container" style="overflow-x: auto; border: 1px solid #e2e8f0; border-radius: 12px; background: #ffffff;">
                <table class="macos-file-table hp-table-clean">
                    <thead>
                        <tr>
                            <th style="text-align: left;">Tanggal &amp; Shift</th>
                            <th style="text-align: left;">No. Dokumen</th>
                            <th style="text-align: left;">Produk Jadi (FG)</th>
                            <th style="text-align: right;">Setor Kemas</th>
                            <th style="text-align: right;">Total Pcs</th>
                            <th style="text-align: right;">Terima Gudang</th>
                            <th style="text-align: center;">Verifikasi</th>
                            <th style="text-align: center;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="hpTableBody">
                        @forelse ($fgRows as $r)
                            @php
                                $hay = strtolower($r['tgl_fmt'] . ' ' . $r['no'] . ' ' . $r['barang_nm'] . ' ' . $r['barang_cd'] . ' ' . $r['batch_no'] . ' ' . $r['operator']);
                            @endphp
                            <tr class="hp-data-row"
                                data-lini="ALL"
                                data-verif="{{ $r['verif_status'] }}"
                                data-search="{{ $hay }}">
                                <td style="white-space: nowrap;">
                                    <div style="font-weight: 600; color: #0f172a;">{{ $r['tgl_fmt'] }}</div>
                                    <div style="font-size: 0.72rem; color: #64748b;">Shift {{ $r['shift'] }} &bull; {{ $r['operator'] }}</div>
                                </td>
                                <td style="white-space: nowrap;">
                                    <a href="{{ $r['detail_url'] }}" class="hp-doc-link">{{ $r['no'] }}</a>
                                    <div style="font-size: 0.72rem; color: #64748b;">Batch: {{ $r['batch_no'] }}</div>
                                </td>
                                <td>
                                    <div style="display: flex; align-items: center; gap: 0.4rem; flex-wrap: wrap;">
                                        <span style="font-weight: 600; color: #0f172a;">{{ $r['barang_nm'] }}</span>
                                        @if (!empty($r['is_kw2']))
                                            <span style="display: inline-block; padding: 1px 6px; border-radius: 5px; font-size: 0.67rem; font-weight: 700; background: #fffbeb; color: #b45309; border: 1px solid #fde68a;">KW 2</span>
                                        @endif
                                    </div>
                                    <div style="font-size: 0.72rem; color: #64748b;">{{ $r['barang_cd'] }}</div>
                                </td>
                                <td style="text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; font-weight: 700; color: #0f172a;">
                                    {{ $fmtNum($r['karton_qty']) }} Ktn
                                </td>
                                <td style="text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; color: #475569;">
                                    {{ $fmtNum($r['pcs_qty'], 0) }} Pcs
                                </td>
                                <td style="text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; font-weight: 600; color: #0f172a;">
                                    @if ($r['terima_karton'] !== null)
                                        {{ $fmtNum($r['terima_karton']) }} Ktn
                                    @else
                                        <span style="color: #94a3b8;">-</span>
                                    @endif
                                </td>
                                <td style="text-align: center; white-space: nowrap;">
                                    @if ($r['verif_status'] === 'TERVERIFIKASI')
                                        <span class="hp-badge verified">Terverifikasi</span>
                                    @elseif ($r['verif_status'] === 'REVISI')
                                        <span class="hp-badge revisi">Perlu Cek Ulang</span>
                                    @else
                                        <span class="hp-badge waiting">Menunggu</span>
                                    @endif
                                </td>
                                <td style="text-align: center; white-space: nowrap;">
                                    <a href="{{ $r['detail_url'] }}" class="hp-btn-detail">Detail</a>
                                </td>
                            </tr>
                        @empty
                        @endforelse
                        <tr id="hpEmptyRow" style="{{ $fgRows->isNotEmpty() ? 'display: none;' : '' }}">
                            <td colspan="8" style="text-align: center; padding: 1.75rem; color: #64748b;">
                                Belum ada data pengemasan FG untuk {{ $pabrikLabel }} pada periode ini.
                            </td>
                        </tr>
                    </tbody>
                </table>
                <div id="hpPaginationBar" class="hp-pagination-bar" style="{{ $fgRows->isEmpty() ? 'display: none;' : '' }}">
                    <div class="hp-page-info">
                        <span id="hpPageSummary">-</span>
                        <label style="display: inline-flex; align-items: center; gap: 0.35rem;">
                            <span>Baris:</span>
                            <select id="hpPageSize" class="hp-page-size" onchange="changeHpPageSize(this.value)">
                                <option value="10" selected>10</option>
                                <option value="25">25</option>
                                <option value="50">50</option>
                            </select>
                        </label>
                    </div>
                    <div id="hpPageControls" class="hp-page-controls"></div>
                </div>
            </div>
        </div>
    @else
        {{-- TAB 3: SORTIR ULANG / REWORK (KW 2) - TERPISAH DARI KALKULASI RENDEMEN MASAK HARIAN --}}
        <div class="hp-kpi-row">
            <div class="macos-kpi-card">
                <div class="kpi-top-row">
                    <span class="kpi-label">Hasil Sortir KW 2</span>
                    <span class="kpi-chip amber">Rework</span>
                </div>
                <div class="kpi-value-big" style="color: #0f172a;">
                    {{ $fmtNum($reworkKpi['total_kw2_kg'] ?? 0) }} <span style="font-size: 0.95rem; font-weight: 600; color: #71717a;">Kg</span>
                </div>
                <div class="kpi-sub-text">
                    <span>Curah layak kemas hasil sortir ulang</span>
                </div>
            </div>

            <div class="macos-kpi-card">
                <div class="kpi-top-row">
                    <span class="kpi-label">Total Dokumen Sortir</span>
                    <span class="kpi-chip neutral">{{ $pabrik }}</span>
                </div>
                <div class="kpi-value-big" style="color: #0f172a;">
                    {{ $reworkKpi['total_batch'] ?? 0 }} <span style="font-size: 0.95rem; font-weight: 600; color: #71717a;">Dokumen</span>
                </div>
                <div class="kpi-sub-text">
                    <span>Terpisah dari output masak singkong</span>
                </div>
            </div>

            <div class="macos-kpi-card">
                <div class="kpi-top-row">
                    <span class="kpi-label">Susut / Waste Sortir</span>
                    <span class="kpi-chip {{ ($reworkKpi['total_waste_kg'] ?? 0) > 0 ? 'red' : 'neutral' }}">Afkir Sortir</span>
                </div>
                <div class="kpi-value-big" style="color: {{ ($reworkKpi['total_waste_kg'] ?? 0) > 0 ? '#b91c1c' : '#0f172a' }};">
                    {{ $fmtNum($reworkKpi['total_waste_kg'] ?? 0) }} <span style="font-size: 0.95rem; font-weight: 600; color: #71717a;">Kg</span>
                </div>
                <div class="kpi-sub-text">
                    <span>Lengket, remahan, &amp; afkir sortir</span>
                </div>
            </div>

            <div class="macos-kpi-card">
                <div class="kpi-top-row">
                    <span class="kpi-label">Verifikasi Gudang</span>
                    <span class="kpi-chip green">Audit</span>
                </div>
                <div class="kpi-value-big" style="color: #0f172a;">
                    {{ $reworkKpi['verified_count'] ?? 0 }}/{{ $reworkKpi['total_batch'] ?? 0 }}
                </div>
                <div class="kpi-sub-text">
                    <span>Batch sortir diterima gudang WIP</span>
                </div>
            </div>
        </div>

        {{-- LAPIS 2: 2 GRAFIK SORTIR ULANG (KW 2) --}}
        <div class="hp-charts-grid">
            <div class="hp-chart-card">
                @php
                    $rwkTrendCount = count($reworkTrendChart['output'] ?? []);
                    $rwkAvgDay = $rwkTrendCount > 0 ? array_sum($reworkTrendChart['output']) / $rwkTrendCount : 0;
                    $rwkMaxVal = $rwkTrendCount > 0 ? max($reworkTrendChart['output']) : 0;
                    $rwkMaxIdx = $rwkTrendCount > 0 ? array_search($rwkMaxVal, $reworkTrendChart['output'], true) : false;
                    $rwkMaxLbl = ($rwkMaxIdx !== false && isset($reworkTrendChart['labels'][$rwkMaxIdx])) ? $reworkTrendChart['labels'][$rwkMaxIdx] : '-';
                @endphp
                <div class="hp-chart-head">
                    <div>
                        <div class="hp-chart-title">Tren Hasil Sortir KW 2 &amp; Susut (Kg) <span style="font-size: 0.7rem; font-weight: 600; color: #64748b; background: #f1f5f9; padding: 0.12rem 0.45rem; border-radius: 5px; margin-left: 0.35rem; vertical-align: middle;">{{ $reworkTrendChart['mode_badge'] ?? 'Harian' }}</span></div>
                        <div class="hp-chart-sub">
                            @if ($rwkTrendCount > 0)
                                Rata-rata <strong>{{ $fmtNum($rwkAvgDay, 1) }} Kg/{{ $reworkTrendChart['unit_label'] ?? 'hari' }}</strong> ({{ $rwkTrendCount }} {{ $reworkTrendChart['unit_short'] ?? 'hari' }}) &bull; Tertinggi <strong>{{ $fmtNum($rwkMaxVal, 0) }} Kg</strong> ({{ $rwkMaxLbl }})
                            @else
                                Per tanggal sortir &bull; {{ $pabrik }}
                            @endif
                        </div>
                    </div>
                    @if ($rwkTrendCount > 0)
                        <div class="hp-chart-switch" id="hpReworkTrendSwitch">
                            <button type="button" class="hp-chart-sw-btn active" data-mode="ALL" onclick="setHpReworkTrendMode('ALL', this)">Semua</button>
                            <button type="button" class="hp-chart-sw-btn" data-mode="KW2" onclick="setHpReworkTrendMode('KW2', this)">
                                <span class="hp-sw-dot" style="background: #b8864b;"></span>KW 2
                            </button>
                            <button type="button" class="hp-chart-sw-btn" data-mode="WASTE" onclick="setHpReworkTrendMode('WASTE', this)">
                                <span class="hp-sw-dot" style="background: #b91c1c;"></span>Susut
                            </button>
                        </div>
                    @endif
                </div>
                @if ($rwkTrendCount > 0)
                    <div class="hp-chart-canvas-wrap"><canvas id="hpChartTrend"></canvas></div>
                @else
                    <div class="hp-chart-empty">Belum ada data sortir ulang (KW 2) pada periode ini.</div>
                @endif
            </div>

            <div class="hp-chart-card">
                @php
                    $rwkTotalItems = count($reworkProdChart['labels'] ?? []);
                    $rwkMaxLegend = 6;
                @endphp
                <div class="hp-chart-head">
                    <div>
                        <div class="hp-chart-title">Komposisi Hasil Sortir (Kg)</div>
                        <div class="hp-chart-sub">{{ $rwkTotalItems }} jenis hasil &amp; susut periode ini</div>
                    </div>
                    @if ($rwkTotalItems > 0)
                        <button type="button" class="hp-card-link-btn" onclick="openHpBreakdownModal()">Lihat Semua ({{ $rwkTotalItems }})</button>
                    @endif
                </div>
                @if ($rwkTotalItems > 0)
                    @php
                        $rwkSliceColors = ['#b8864b', '#2b5b84', '#b91c1c', '#64748b', '#6d6a94', '#4f7a65', '#8c6d5a', '#4b6584', '#7a8b99', '#94a3b8'];
                        $rwkDonutTotal = array_sum($reworkProdChart['values']);
                    @endphp
                    <div class="hp-donut-layout">
                        <div class="hp-donut-box">
                            <canvas id="hpChartBreakdown"></canvas>
                            <div class="hp-donut-center">
                                <div class="hp-donut-center-val">{{ $fmtNum($rwkDonutTotal, 1) }}</div>
                                <div class="hp-donut-center-lbl">Total Kg</div>
                            </div>
                        </div>
                        <div class="hp-donut-legend">
                            @foreach (array_slice($reworkProdChart['labels'], 0, $rwkMaxLegend) as $idx => $lbl)
                                @php
                                    $val = (float) ($reworkProdChart['values'][$idx] ?? 0);
                                    $pct = $rwkDonutTotal > 0 ? round(($val / $rwkDonutTotal) * 100, 1) : 0;
                                    $col = $rwkSliceColors[$idx % count($rwkSliceColors)];
                                @endphp
                                <div class="hp-donut-row" title="{{ $lbl }}">
                                    <div class="hp-donut-name">
                                        <span class="hp-donut-dot" style="background: {{ $col }};"></span>
                                        <span>{{ $lbl }}</span>
                                    </div>
                                    <div class="hp-donut-val">
                                        {{ $fmtNum($val, 1) }} Kg<span class="hp-donut-pct">({{ $fmtNum($pct, 1) }}%)</span>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @else
                    <div class="hp-chart-empty">Belum ada data komposisi sortir ulang.</div>
                @endif
            </div>
        </div>

        <div class="macos-content-section">
            <div class="your-file-toolbar" style="margin-bottom: 0.85rem;">
                <div>
                    <div style="font-size: 0.95rem; font-weight: 700; color: #0f172a;">Daftar Dokumen Sortir Ulang (KW 2)</div>
                </div>
                <div class="file-toolbar-right-actions">
                    <div class="hp-top-search">
                        <svg width="14" height="14" fill="none" stroke="#64748b" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                        <input type="text" id="hpSearchInput" placeholder="Cari dokumen RWK, produk, batch..." oninput="filterHpTable()">
                    </div>
                    <select id="hpVerifFilter" class="hp-select" onchange="filterHpTable()">
                        <option value="ALL">Semua Status</option>
                        <option value="TERVERIFIKASI">Terverifikasi</option>
                        <option value="MENUNGGU">Menunggu Gudang</option>
                        <option value="REVISI">Perlu Cek Ulang</option>
                    </select>
                </div>
            </div>

            <div class="file-table-container" style="overflow-x: auto; border: 1px solid #e2e8f0; border-radius: 12px; background: #ffffff;">
                <table class="macos-file-table hp-table-clean">
                    <thead>
                        <tr>
                            <th style="text-align: left;">Tanggal</th>
                            <th style="text-align: left;">No. Dokumen &amp; Batch</th>
                            <th style="text-align: left;">Produk Hasil Sortir (KW 2)</th>
                            <th style="text-align: right;">Hasil Sortir KW 2</th>
                            <th style="text-align: right;">Susut / Afkir Sortir</th>
                            <th style="text-align: center;">Verifikasi</th>
                            <th style="text-align: center;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="hpTableBody">
                        @forelse ($reworkRows as $r)
                            @php
                                $hay = strtolower($r['tgl_fmt'] . ' ' . $r['no'] . ' ' . $r['lini'] . ' ' . $r['varian_summary'] . ' ' . $r['batch_no']);
                            @endphp
                            <tr class="hp-data-row"
                                data-lini="ALL"
                                data-verif="{{ $r['verif_status'] }}"
                                data-search="{{ $hay }}">
                                <td style="white-space: nowrap;">
                                    <div style="font-weight: 600; color: #0f172a;">{{ $r['tgl_fmt'] }}</div>
                                    <div style="font-size: 0.72rem; color: #b45309; font-weight: 600;">Sortir Ulang</div>
                                </td>
                                <td style="white-space: nowrap;">
                                    <a href="{{ $r['detail_url'] }}" class="hp-doc-link">{{ $r['no'] }}</a>
                                    <div style="font-size: 0.72rem; color: #64748b;">Batch: {{ $r['batch_no'] }}</div>
                                </td>
                                <td>
                                    <div style="display: flex; align-items: center; gap: 0.4rem; flex-wrap: wrap;">
                                        <span style="font-weight: 600; color: #0f172a;">{{ $r['varian_summary'] ?: 'Curah Sortir KW 2' }}</span>
                                        <span style="display: inline-block; padding: 1px 6px; border-radius: 5px; font-size: 0.67rem; font-weight: 700; background: #fffbeb; color: #b45309; border: 1px solid #fde68a;">KW 2</span>
                                    </div>
                                    <div style="font-size: 0.72rem; color: #64748b;">{{ $r['lini'] }}</div>
                                </td>
                                <td style="text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; font-weight: 700; color: #0f172a;">
                                    {{ $fmtNum($r['output_kg']) }} Kg
                                </td>
                                <td style="text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; color: {{ ($r['waste_kg'] ?? 0) > 0 ? '#b91c1c' : '#64748b' }}; font-weight: 600;">
                                    {{ $fmtNum($r['waste_kg'] ?? 0) }} Kg
                                </td>
                                <td style="text-align: center; white-space: nowrap;">
                                    @if ($r['verif_status'] === 'TERVERIFIKASI')
                                        <span class="hp-badge verified">Terverifikasi</span>
                                    @elseif ($r['verif_status'] === 'REVISI')
                                        <span class="hp-badge revisi">Perlu Cek Ulang</span>
                                    @else
                                        <span class="hp-badge waiting">Menunggu</span>
                                    @endif
                                </td>
                                <td style="text-align: center; white-space: nowrap;">
                                    <a href="{{ $r['detail_url'] }}" class="hp-btn-detail">Detail</a>
                                </td>
                            </tr>
                        @empty
                        @endforelse
                        <tr id="hpEmptyRow" style="{{ $reworkRows->isNotEmpty() ? 'display: none;' : '' }}">
                            <td colspan="7" style="text-align: center; padding: 1.75rem; color: #64748b;">
                                Belum ada dokumen sortir ulang (KW 2) untuk {{ $pabrikLabel }} pada periode ini.
                            </td>
                        </tr>
                    </tbody>
                </table>
                <div id="hpPaginationBar" class="hp-pagination-bar" style="{{ $reworkRows->isEmpty() ? 'display: none;' : '' }}">
                    <div class="hp-page-info">
                        <span id="hpPageSummary">-</span>
                        <label style="display: inline-flex; align-items: center; gap: 0.35rem;">
                            <span>Baris:</span>
                            <select id="hpPageSize" class="hp-page-size" onchange="changeHpPageSize(this.value)">
                                <option value="10" selected>10</option>
                                <option value="25">25</option>
                                <option value="50">50</option>
                            </select>
                        </label>
                    </div>
                    <div id="hpPageControls" class="hp-page-controls"></div>
                </div>
            </div>
        </div>
    @endif

</div>

{{-- MODAL RINCIAN KOMPOSISI (TABEL STANDAR ERP / ODOO) --}}
@php
    $modalItems = $tab === 'wip' ? $wipLiniChart : ($tab === 'rework' ? ($reworkProdChart ?? ['labels' => [], 'values' => []]) : $fgProdChart);
    $modalTotal = array_sum($modalItems['values']);
    $modalUnit = in_array($tab, ['wip', 'rework'], true) ? 'Kg' : 'Ktn';
    $modalDec = in_array($tab, ['wip', 'rework'], true) ? 2 : 0;
    $modalColors = ['#2b5b84', '#2e7d75', '#64748b', '#b8864b', '#6d6a94', '#4f7a65', '#8c6d5a', '#4b6584', '#7a8b99', '#94a3b8'];
@endphp
<div id="hpBreakdownModal" class="hp-bd-overlay" onclick="if(event.target === this) closeHpBreakdownModal()">
    <div class="hp-bd-dialog">
        <div class="hp-bd-head">
            <div>
                <div class="hp-bd-title">{{ $tab === 'wip' ? 'Rincian Varian Output WIP' : ($tab === 'rework' ? 'Rincian Komposisi Sortir Ulang (KW 2)' : 'Rincian Produk Jadi (FG)') }}</div>
                <div class="hp-bd-sub">{{ $pabrikLabel }} &bull; {{ $periodText }}</div>
            </div>
            <button type="button" class="hp-bd-close" onclick="closeHpBreakdownModal()" title="Tutup">&times;</button>
        </div>

        <div class="hp-bd-toolbar">
            <div class="hp-bd-search-wrap">
                <svg width="14" height="14" fill="none" stroke="#6b7280" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
                <input type="text" id="hpBreakdownSearch" class="hp-bd-search-input" placeholder="Cari varian / produk..." oninput="filterHpBreakdownModal(this.value)">
            </div>
        </div>

        <div class="hp-bd-table-wrap">
            <table class="hp-bd-table">
                <thead>
                    <tr>
                        <th style="text-align: left; width: 42px;">No</th>
                        <th style="text-align: left;">Nama {{ $tab === 'wip' ? 'Varian' : 'Produk' }}</th>
                        <th style="text-align: right;">Total ({{ $modalUnit }})</th>
                        <th style="text-align: right; width: 84px;">Porsi</th>
                    </tr>
                </thead>
                <tbody id="hpBreakdownModalBody">
                    @foreach ($modalItems['labels'] as $mIdx => $mLbl)
                        @php
                            $mVal = (float) ($modalItems['values'][$mIdx] ?? 0);
                            $mPct = $modalTotal > 0 ? round(($mVal / $modalTotal) * 100, 1) : 0;
                            $mCol = $modalColors[$mIdx % count($modalColors)];
                        @endphp
                        <tr class="hp-bd-row" data-name="{{ strtolower($mLbl) }}">
                            <td style="text-align: left; color: #9ca3af; width: 42px;">{{ $mIdx + 1 }}</td>
                            <td>
                                <div class="hp-bd-name-cell">
                                    <span class="hp-bd-dot" style="background: {{ $mCol }};"></span>
                                    <span>{{ $mLbl }}</span>
                                </div>
                            </td>
                            <td style="text-align: right; font-weight: 600; font-variant-numeric: tabular-nums; white-space: nowrap;">
                                {{ $fmtNum($mVal, $modalDec) }} {{ $modalUnit }}
                            </td>
                            <td style="text-align: right; color: #4b5563; font-variant-numeric: tabular-nums;">
                                {{ $fmtNum($mPct, 1) }}%
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="2">Total ({{ count($modalItems['labels']) }} item)</td>
                        <td style="text-align: right; font-variant-numeric: tabular-nums;">{{ $fmtNum($modalTotal, $modalDec) }} {{ $modalUnit }}</td>
                        <td style="text-align: right;">100%</td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <div class="hp-bd-foot">
            <button type="button" onclick="closeHpBreakdownModal()" style="padding: 0.4rem 0.9rem; border-radius: 6px; border: 1px solid #d1d5db; background: #ffffff; color: #111827; font-size: 0.8rem; font-weight: 600; cursor: pointer;">Tutup</button>
        </div>
    </div>
</div>

<script>
    (function () {
        // --- 1. CLIENT-SIDE TABLE FILTER + INSTANT PAGINATION ---
        let hpCurrentPage = 1;
        let hpPageSize = 10;

        window.changeHpPageSize = function (val) {
            hpPageSize = Math.max(5, parseInt(val, 10) || 10);
            hpCurrentPage = 1;
            window.filterHpTable(false);
        };

        window.goHpPage = function (page) {
            hpCurrentPage = Math.max(1, parseInt(page, 10) || 1);
            window.filterHpTable(false);
        };

        function buildPageNumbers(current, total) {
            if (total <= 7) return Array.from({ length: total }, (_, i) => i + 1);
            const pages = [1];
            if (current > 3) pages.push('...');
            const start = Math.max(2, current - 1);
            const end = Math.min(total - 1, current + 1);
            for (let i = start; i <= end; i++) pages.push(i);
            if (current < total - 2) pages.push('...');
            pages.push(total);
            return pages;
        }

        window.filterHpTable = function (resetPage = true) {
            if (resetPage) hpCurrentPage = 1;
            const lini = document.getElementById('hpLiniFilter')?.value || 'ALL';
            const verif = document.getElementById('hpVerifFilter')?.value || 'ALL';
            const q = (document.getElementById('hpSearchInput')?.value || '').trim().toLowerCase();

            const allRows = Array.from(document.querySelectorAll('#hpTableBody tr.hp-data-row'));
            const matched = [];

            allRows.forEach(tr => {
                const rLini = tr.dataset.lini || 'ALL';
                const rVerif = tr.dataset.verif || '';
                const rHay = tr.dataset.search || '';
                let ok = true;
                if (lini !== 'ALL' && rLini !== lini) ok = false;
                if (verif !== 'ALL' && rVerif !== verif) ok = false;
                if (q && !rHay.includes(q)) ok = false;
                if (ok) matched.push(tr);
                else tr.style.display = 'none';
            });

            const total = matched.length;
            const totalPages = Math.max(1, Math.ceil(total / hpPageSize));
            if (hpCurrentPage > totalPages) hpCurrentPage = totalPages;

            const startIdx = (hpCurrentPage - 1) * hpPageSize;
            const endIdx = Math.min(total, startIdx + hpPageSize);

            matched.forEach((tr, idx) => {
                tr.style.display = (idx >= startIdx && idx < endIdx) ? '' : 'none';
            });

            const emptyRow = document.getElementById('hpEmptyRow');
            if (emptyRow) emptyRow.style.display = total === 0 ? '' : 'none';

            const pgBar = document.getElementById('hpPaginationBar');
            const pgSummary = document.getElementById('hpPageSummary');
            const pgControls = document.getElementById('hpPageControls');

            if (pgBar) {
                pgBar.style.display = total === 0 ? 'none' : 'flex';
            }
            if (pgSummary && total > 0) {
                pgSummary.innerHTML = `Menampilkan <strong>${startIdx + 1}–${endIdx}</strong> dari <strong>${total}</strong> batch`;
            }
            if (pgControls && total > 0) {
                const items = buildPageNumbers(hpCurrentPage, totalPages);
                let html = `<button type="button" class="hp-pg-btn" onclick="goHpPage(${hpCurrentPage - 1})" ${hpCurrentPage <= 1 ? 'disabled' : ''} title="Sebelumnya">&lsaquo;</button>`;
                items.forEach(item => {
                    if (item === '...') {
                        html += `<span class="hp-pg-dots">&hellip;</span>`;
                    } else {
                        html += `<button type="button" class="hp-pg-btn ${item === hpCurrentPage ? 'active' : ''}" onclick="goHpPage(${item})">${item}</button>`;
                    }
                });
                html += `<button type="button" class="hp-pg-btn" onclick="goHpPage(${hpCurrentPage + 1})" ${hpCurrentPage >= totalPages ? 'disabled' : ''} title="Berikutnya">&rsaquo;</button>`;
                pgControls.innerHTML = html;
            }
        };

        // Terapkan pagination 10 baris saat halaman pertama kali dimuat
        window.filterHpTable(true);

        // --- 2. 2-PANEL ERP DATE RANGE PICKER (MONTH & YEAR DRILLDOWN) ---
        const MONTH_FULL_ID = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
        const MONTH_SHORT_ID = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
        let hpCalYear = new Date().getFullYear();
        let hpCalMonth = new Date().getMonth();
        let hpCalView = 'DAYS';
        let hpDraftFrom = @json($dateFrom);
        let hpDraftTo = @json($dateTo);
        let hpDraftPreset = @json($preset);

        function fmtIso(d) {
            return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
        }

        function fmtPretty(iso, withYear = true) {
            if (!iso || iso.length < 10) return '';
            const [y, m, d] = iso.split('-');
            const mTxt = MONTH_SHORT_ID[parseInt(m, 10) - 1] || m;
            return withYear ? `${d} ${mTxt} ${y}` : `${d} ${mTxt}`;
        }

        function updateHpSummary() {
            const el = document.getElementById('hpDpSummary');
            if (!el) return;
            if (!hpDraftFrom && !hpDraftTo) el.textContent = 'Semua periode';
            else if (hpDraftFrom && (!hpDraftTo || hpDraftFrom === hpDraftTo)) el.textContent = fmtPretty(hpDraftFrom, true);
            else {
                const sameY = hpDraftFrom.slice(0, 4) === hpDraftTo.slice(0, 4);
                el.textContent = `${fmtPretty(hpDraftFrom, !sameY)} – ${fmtPretty(hpDraftTo, true)}`;
            }
        }

        function renderHpCal() {
            const titleEl = document.getElementById('hpCalTitle');
            const wkEl = document.getElementById('hpCalWeekdays');
            const daysEl = document.getElementById('hpCalDays');
            if (!daysEl) return;

            if (hpCalView === 'MONTHS') {
                if (titleEl) titleEl.textContent = `${hpCalYear}`;
                if (wkEl) wkEl.style.display = 'none';
                daysEl.className = 'hp-dp-grid-12';
                daysEl.innerHTML = MONTH_SHORT_ID.map((m, i) =>
                    `<button type="button" class="hp-dp-cell-lg ${i === hpCalMonth ? 'is-current' : ''}" onclick="selectHpCalMonth(${i})">${m}</button>`
                ).join('');
                updateHpSummary();
                return;
            }

            if (hpCalView === 'YEARS') {
                const sY = Math.floor(hpCalYear / 12) * 12;
                if (titleEl) titleEl.textContent = `${sY} – ${sY + 11}`;
                if (wkEl) wkEl.style.display = 'none';
                daysEl.className = 'hp-dp-grid-12';
                let h = '';
                for (let y = sY; y <= sY + 11; y++) {
                    h += `<button type="button" class="hp-dp-cell-lg ${y === hpCalYear ? 'is-current' : ''}" onclick="selectHpCalYear(${y})">${y}</button>`;
                }
                daysEl.innerHTML = h;
                updateHpSummary();
                return;
            }

            if (titleEl) titleEl.textContent = `${MONTH_FULL_ID[hpCalMonth]} ${hpCalYear}`;
            if (wkEl) wkEl.style.display = 'grid';
            daysEl.className = 'hp-dp-days';

            const todayIso = fmtIso(new Date());
            const firstDow = new Date(hpCalYear, hpCalMonth, 1).getDay();
            const daysInMonth = new Date(hpCalYear, hpCalMonth + 1, 0).getDate();
            const prevDays = new Date(hpCalYear, hpCalMonth, 0).getDate();
            const effTo = hpDraftTo || hpDraftFrom;

            const cell = (iso, num, outside) => {
                const c = ['hp-dp-day'];
                if (outside) c.push('is-outside');
                if (iso === todayIso) c.push('is-today');
                if (hpDraftFrom && effTo) {
                    if (iso === hpDraftFrom) c.push('is-start');
                    if (iso === effTo) c.push('is-end');
                    if (iso > hpDraftFrom && iso < effTo) c.push('in-range');
                }
                return `<button type="button" class="${c.join(' ')}" onclick="pickHpDay('${iso}')">${num}</button>`;
            };

            let html = '';
            for (let i = firstDow - 1; i >= 0; i--) {
                const d = prevDays - i;
                html += cell(fmtIso(new Date(hpCalYear, hpCalMonth - 1, d)), d, true);
            }
            for (let d = 1; d <= daysInMonth; d++) {
                html += cell(fmtIso(new Date(hpCalYear, hpCalMonth, d)), d, false);
            }
            const trailing = (7 - ((firstDow + daysInMonth) % 7)) % 7;
            for (let d = 1; d <= trailing; d++) {
                html += cell(fmtIso(new Date(hpCalYear, hpCalMonth + 1, d)), d, true);
            }
            daysEl.innerHTML = html;
            updateHpSummary();
        }

        window.toggleHpDp = function (e) {
            if (e) e.stopPropagation();
            const pop = document.getElementById('hpDpPopover');
            if (!pop) return;
            if (!pop.classList.contains('open')) {
                hpCalView = 'DAYS';
                const focus = hpDraftTo || hpDraftFrom;
                if (focus && focus.length >= 10) {
                    hpCalYear = parseInt(focus.slice(0, 4), 10);
                    hpCalMonth = parseInt(focus.slice(5, 7), 10) - 1;
                } else {
                    const n = new Date();
                    hpCalYear = n.getFullYear();
                    hpCalMonth = n.getMonth();
                }
                renderHpCal();
            }
            pop.classList.toggle('open');
        };

        window.cycleHpCalView = function () {
            hpCalView = hpCalView === 'DAYS' ? 'MONTHS' : (hpCalView === 'MONTHS' ? 'YEARS' : 'DAYS');
            renderHpCal();
        };
        window.selectHpCalMonth = function (m) { hpCalMonth = m; hpCalView = 'DAYS'; renderHpCal(); };
        window.selectHpCalYear = function (y) { hpCalYear = y; hpCalView = 'MONTHS'; renderHpCal(); };
        window.shiftHpCalNav = function (delta) {
            if (hpCalView === 'MONTHS') hpCalYear += delta;
            else if (hpCalView === 'YEARS') hpCalYear += delta * 12;
            else {
                hpCalMonth += delta;
                if (hpCalMonth < 0) { hpCalMonth = 11; hpCalYear--; }
                else if (hpCalMonth > 11) { hpCalMonth = 0; hpCalYear++; }
            }
            renderHpCal();
        };

        window.pickHpDay = function (iso) {
            hpDraftPreset = 'CUSTOM';
            if (!hpDraftFrom || (hpDraftFrom && hpDraftTo)) {
                hpDraftFrom = iso;
                hpDraftTo = '';
            } else if (iso < hpDraftFrom) {
                hpDraftTo = hpDraftFrom;
                hpDraftFrom = iso;
            } else {
                hpDraftTo = iso;
            }
            document.querySelectorAll('#hpDpPopover .hp-dp-preset').forEach(b => b.classList.remove('active'));
            renderHpCal();
        };

        window.applyHpPreset = function (preset) {
            const today = new Date();
            let f = '', t = '';
            if (preset === 'TODAY') { f = t = fmtIso(today); }
            else if (preset === '7D') { const s = new Date(today); s.setDate(s.getDate() - 7); f = fmtIso(s); t = fmtIso(today); }
            else if (preset === '30D') { const s = new Date(today); s.setDate(s.getDate() - 30); f = fmtIso(s); t = fmtIso(today); }
            else if (preset === 'MONTH') { f = fmtIso(new Date(today.getFullYear(), today.getMonth(), 1)); t = fmtIso(today); }
            else if (preset === 'LAST_MONTH') { f = fmtIso(new Date(today.getFullYear(), today.getMonth() - 1, 1)); t = fmtIso(new Date(today.getFullYear(), today.getMonth(), 0)); }

            document.getElementById('hpPresetInput').value = preset;
            document.getElementById('hpDateFromInput').value = f;
            document.getElementById('hpDateToInput').value = t;
            document.getElementById('hpDateForm').submit();
        };

        window.commitHpDate = function () {
            const finalFrom = hpDraftFrom;
            const finalTo = hpDraftTo || hpDraftFrom;
            document.getElementById('hpPresetInput').value = (!finalFrom && !finalTo) ? 'ALL' : (hpDraftPreset || 'CUSTOM');
            document.getElementById('hpDateFromInput').value = finalFrom;
            document.getElementById('hpDateToInput').value = finalTo;
            document.getElementById('hpDateForm').submit();
        };

        document.addEventListener('click', function (e) {
            const wrap = document.getElementById('hpDpWrap');
            if (wrap && !wrap.contains(e.target)) {
                document.getElementById('hpDpPopover')?.classList.remove('open');
            }
        });

        // --- 3. MONOCHROME CHART.JS INITIALIZATION (AREA LINE + DONUT, PJAX-SAFE) ---
        function initHpCharts() {
            if (typeof Chart === 'undefined') return;
            Chart.defaults.font.family = "Inter, -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif";
            Chart.defaults.color = '#64748b';

            const activeTab = @json($tab);
            const trendCanvas = document.getElementById('hpChartTrend');
            const breakdownCanvas = document.getElementById('hpChartBreakdown');
            if (trendCanvas) Chart.getChart(trendCanvas)?.destroy();
            if (breakdownCanvas) Chart.getChart(breakdownCanvas)?.destroy();
            const SLATE_PALETTE = ['#2b5b84', '#2e7d75', '#64748b', '#b8864b', '#6d6a94', '#4f7a65', '#8c6d5a', '#4b6584', '#7a8b99', '#94a3b8'];

            function makeAreaGradient(ctx, rgbStr) {
                const grad = ctx.createLinearGradient(0, 0, 0, 210);
                grad.addColorStop(0, `rgba(${rgbStr}, 0.18)`);
                grad.addColorStop(1, `rgba(${rgbStr}, 0.00)`);
                return grad;
            }

            // Lightweight plugin: render exact value above each point (when <= 14 points for clean readability)
            const hpPointLabelPlugin = {
                id: 'hpPointLabels',
                afterDatasetsDraw(chart) {
                    const labelsCount = chart.data.labels?.length || 0;
                    if (labelsCount === 0 || labelsCount > 14) return;
                    const { ctx } = chart;
                    ctx.save();
                    ctx.font = "600 10.5px Inter, -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif";
                    ctx.textAlign = 'center';
                    ctx.textBaseline = 'bottom';

                    chart.data.datasets.forEach((ds, dsIdx) => {
                        if (ds.hidden) return;
                        // Only label the primary visible dataset (avoid overlapping labels when both WIP & Berko shown)
                        if (dsIdx === 1 && !chart.data.datasets[0].hidden) return;
                        const meta = chart.getDatasetMeta(dsIdx);
                        meta.data.forEach((pt, i) => {
                            const val = Number(ds.data[i] || 0);
                            if (val <= 0) return;
                            const txt = val.toLocaleString('id-ID', { maximumFractionDigits: 1 });
                            ctx.fillStyle = ds.borderColor || '#0f172a';
                            ctx.fillText(txt, pt.x, pt.y - 8);
                        });
                    });
                    ctx.restore();
                }
            };

            function drillToDateInTable(dateFmt) {
                if (!dateFmt) return;
                const inp = document.getElementById('hpSearchInput');
                if (inp) {
                    inp.value = dateFmt;
                    window.filterHpTable();
                    inp.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    inp.focus();
                }
            }

            if (activeTab === 'wip') {
                const wipTrend = @json($wipTrendChart);
                const wipVarian = @json($wipLiniChart);

                if (trendCanvas && wipTrend.labels.length) {
                    const ctx = trendCanvas.getContext('2d');
                    const wipTrendChartObj = new Chart(ctx, {
                        type: 'line',
                        plugins: [hpPointLabelPlugin],
                        data: {
                            labels: wipTrend.labels,
                            datasets: [
                                {
                                    label: 'Output WIP',
                                    data: wipTrend.output,
                                    borderColor: '#2b5b84',
                                    backgroundColor: makeAreaGradient(ctx, '43, 91, 132'),
                                    fill: true,
                                    cubicInterpolationMode: 'monotone',
                                    tension: 0.4,
                                    borderWidth: 2.25,
                                    pointRadius: 4,
                                    pointHoverRadius: 6,
                                    pointBackgroundColor: '#ffffff',
                                    pointBorderColor: '#2b5b84',
                                    pointBorderWidth: 2,
                                },
                                {
                                    label: 'Berko',
                                    data: wipTrend.berko,
                                    borderColor: '#b8864b',
                                    backgroundColor: makeAreaGradient(ctx, '184, 134, 75'),
                                    fill: false,
                                    cubicInterpolationMode: 'monotone',
                                    tension: 0.4,
                                    borderWidth: 1.9,
                                    borderDash: [4, 4],
                                    pointRadius: 3,
                                    pointHoverRadius: 5,
                                    pointBackgroundColor: '#ffffff',
                                    pointBorderColor: '#b8864b',
                                    pointBorderWidth: 1.9,
                                }
                            ]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            animation: { duration: 750, easing: 'easeOutQuart' },
                            layout: { padding: { top: 20, right: 10 } },
                            interaction: { mode: 'index', intersect: false },
                            onHover: (e, els) => { e.native.target.style.cursor = els.length ? 'pointer' : 'default'; },
                            onClick: (e, els) => {
                                if (els.length) drillToDateInTable(wipTrend.dates_fmt[els[0].index]);
                            },
                            plugins: {
                                legend: { display: false },
                                tooltip: {
                                    backgroundColor: '#0f172a',
                                    titleColor: '#ffffff',
                                    bodyColor: '#e2e8f0',
                                    footerColor: '#94a3b8',
                                    padding: 12,
                                    cornerRadius: 10,
                                    displayColors: true,
                                    callbacks: {
                                        title: (items) => {
                                            const idx = items[0]?.dataIndex;
                                            if (idx === undefined) return '';
                                            const b = wipTrend.batches[idx] || 0;
                                            return `${wipTrend.dates_full[idx]} (${b} Batch)`;
                                        },
                                        label: (c) => ` ${c.dataset.label}: ${Number(c.raw).toLocaleString('id-ID', { maximumFractionDigits: 2 })} Kg`,
                                        afterBody: (items) => {
                                            const idx = items[0]?.dataIndex;
                                            if (idx === undefined) return [];
                                            const out = Number(wipTrend.output[idx] || 0);
                                            const brk = Number(wipTrend.berko[idx] || 0);
                                            const inp = Number(wipTrend.input[idx] || 0);
                                            const lines = [];
                                            if (inp > 0) {
                                                const rend = ((out / inp) * 100).toFixed(2).replace('.', ',');
                                                lines.push(`Input Bahan: ${inp.toLocaleString('id-ID', { maximumFractionDigits: 2 })} Kg`);
                                                lines.push(`Rendemen: ${rend}%`);
                                            }
                                            if (out > 0) {
                                                const bagus = Math.max(0, out - brk);
                                                const pBrk = ((brk / out) * 100).toFixed(1).replace('.', ',');
                                                lines.push(`Bagus: ${bagus.toLocaleString('id-ID', { maximumFractionDigits: 2 })} Kg • Porsi Berko: ${pBrk}%`);
                                            }
                                            if (wipTrend.docs[idx]) {
                                                lines.push(`Dokumen: ${wipTrend.docs[idx]}`);
                                            }
                                            return lines;
                                        },
                                        footer: () => wipTrend.granularity === 'DAY' ? 'Klik titik untuk saring tabel tanggal ini' : 'Klik titik untuk saring tabel bulan ini'
                                    }
                                }
                            },
                            scales: {
                                x: { grid: { display: false }, border: { display: false }, ticks: { font: { size: 11 } } },
                                y: {
                                    beginAtZero: true,
                                    grace: '12%',
                                    grid: { color: '#f1f5f9' },
                                    border: { display: false },
                                    ticks: { font: { size: 11 }, maxTicksLimit: 5, callback: (v) => `${Number(v).toLocaleString('id-ID')} kg` }
                                }
                            }
                        }
                    });

                    window.setHpWipTrendMode = function (mode, btn) {
                        document.querySelectorAll('#hpWipTrendSwitch .hp-chart-sw-btn').forEach(b => b.classList.remove('active'));
                        if (btn) btn.classList.add('active');
                        wipTrendChartObj.data.datasets[0].hidden = (mode === 'BERKO');
                        wipTrendChartObj.data.datasets[1].hidden = (mode === 'WIP');
                        wipTrendChartObj.data.datasets[1].fill = (mode === 'BERKO');
                        wipTrendChartObj.data.datasets[1].borderDash = (mode === 'BERKO') ? [] : [4, 4];
                        wipTrendChartObj.update();
                    };
                }

                if (breakdownCanvas && wipVarian.labels.length) {
                    new Chart(breakdownCanvas, {
                        type: 'doughnut',
                        data: {
                            labels: wipVarian.labels,
                            datasets: [{
                                data: wipVarian.values,
                                backgroundColor: SLATE_PALETTE,
                                borderColor: '#ffffff',
                                borderWidth: wipVarian.labels.length > 10 ? 1 : 2,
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
                                        label: (ctx) => ` ${ctx.label}: ${Number(ctx.raw).toLocaleString('id-ID')} Kg`
                                    }
                                }
                            }
                        }
                    });
                }
            } else if (activeTab === 'rework') {
                const rwkTrend = @json($reworkTrendChart);
                const rwkProd = @json($reworkProdChart);
                const RWK_PALETTE = ['#b8864b', '#2b5b84', '#b91c1c', '#64748b', '#6d6a94', '#4f7a65', '#8c6d5a', '#4b6584', '#7a8b99', '#94a3b8'];

                if (trendCanvas && rwkTrend.labels.length) {
                    const ctx = trendCanvas.getContext('2d');
                    const rwkTrendChartObj = new Chart(ctx, {
                        type: 'line',
                        plugins: [hpPointLabelPlugin],
                        data: {
                            labels: rwkTrend.labels,
                            datasets: [
                                {
                                    label: 'Hasil Sortir KW 2',
                                    data: rwkTrend.output,
                                    borderColor: '#b8864b',
                                    backgroundColor: makeAreaGradient(ctx, '184, 134, 75'),
                                    fill: true,
                                    cubicInterpolationMode: 'monotone',
                                    tension: 0.35,
                                    borderWidth: 2.25,
                                    pointRadius: 4,
                                    pointHoverRadius: 6,
                                    pointBackgroundColor: '#ffffff',
                                    pointBorderColor: '#b8864b',
                                    pointBorderWidth: 2,
                                },
                                {
                                    label: 'Susut / Afkir Sortir',
                                    data: rwkTrend.waste || [],
                                    borderColor: '#b91c1c',
                                    backgroundColor: makeAreaGradient(ctx, '185, 28, 28'),
                                    fill: false,
                                    cubicInterpolationMode: 'monotone',
                                    tension: 0.35,
                                    borderWidth: 1.9,
                                    borderDash: [4, 4],
                                    pointRadius: 3,
                                    pointHoverRadius: 5,
                                    pointBackgroundColor: '#ffffff',
                                    pointBorderColor: '#b91c1c',
                                    pointBorderWidth: 1.9,
                                }
                            ]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            animation: { duration: 750, easing: 'easeOutQuart' },
                            layout: { padding: { top: 20, right: 10 } },
                            interaction: { mode: 'index', intersect: false },
                            onHover: (e, els) => { e.native.target.style.cursor = els.length ? 'pointer' : 'default'; },
                            onClick: (e, els) => {
                                if (els.length) drillToDateInTable(rwkTrend.dates_fmt[els[0].index]);
                            },
                            plugins: {
                                legend: { display: false },
                                tooltip: {
                                    backgroundColor: '#0f172a',
                                    titleColor: '#ffffff',
                                    bodyColor: '#e2e8f0',
                                    footerColor: '#94a3b8',
                                    padding: 12,
                                    cornerRadius: 10,
                                    displayColors: true,
                                    callbacks: {
                                        title: (items) => {
                                            const idx = items[0]?.dataIndex;
                                            if (idx === undefined) return '';
                                            const b = rwkTrend.batches[idx] || 0;
                                            return `${rwkTrend.dates_full[idx]} (${b} Dokumen)`;
                                        },
                                        label: (c) => ` ${c.dataset.label}: ${Number(c.raw).toLocaleString('id-ID', { maximumFractionDigits: 2 })} Kg`,
                                        afterBody: (items) => {
                                            const idx = items[0]?.dataIndex;
                                            if (idx === undefined) return [];
                                            return rwkTrend.docs[idx] ? [`Dokumen: ${rwkTrend.docs[idx]}`] : [];
                                        },
                                        footer: () => rwkTrend.granularity === 'DAY' ? 'Klik titik untuk saring tabel tanggal ini' : 'Klik titik untuk saring tabel bulan ini'
                                    }
                                }
                            },
                            scales: {
                                x: { grid: { display: false }, border: { display: false }, ticks: { font: { size: 11 } } },
                                y: {
                                    beginAtZero: true,
                                    grace: '12%',
                                    grid: { color: '#f1f5f9' },
                                    border: { display: false },
                                    ticks: { font: { size: 11 }, maxTicksLimit: 5, callback: (v) => `${Number(v).toLocaleString('id-ID')} kg` }
                                }
                            }
                        }
                    });

                    window.setHpReworkTrendMode = function (mode, btn) {
                        document.querySelectorAll('#hpReworkTrendSwitch .hp-chart-sw-btn').forEach(b => b.classList.remove('active'));
                        if (btn) btn.classList.add('active');
                        rwkTrendChartObj.data.datasets[0].hidden = (mode === 'WASTE');
                        rwkTrendChartObj.data.datasets[1].hidden = (mode === 'KW2');
                        rwkTrendChartObj.data.datasets[1].fill = (mode === 'WASTE');
                        rwkTrendChartObj.data.datasets[1].borderDash = (mode === 'WASTE') ? [] : [4, 4];
                        rwkTrendChartObj.update();
                    };
                }

                if (breakdownCanvas && rwkProd.labels.length) {
                    new Chart(breakdownCanvas, {
                        type: 'doughnut',
                        data: {
                            labels: rwkProd.labels,
                            datasets: [{
                                data: rwkProd.values,
                                backgroundColor: RWK_PALETTE,
                                borderColor: '#ffffff',
                                borderWidth: rwkProd.labels.length > 10 ? 1 : 2,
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
                                        label: (ctx) => ` ${ctx.label}: ${Number(ctx.raw).toLocaleString('id-ID')} Kg`
                                    }
                                }
                            }
                        }
                    });
                }
            } else {
                const fgTrend = @json($fgTrendChart);
                const fgProd = @json($fgProdChart);

                if (trendCanvas && fgTrend.labels.length) {
                    const ctx = trendCanvas.getContext('2d');
                    new Chart(ctx, {
                        type: 'line',
                        plugins: [hpPointLabelPlugin],
                        data: {
                            labels: fgTrend.labels,
                            datasets: [{
                                label: 'Hasil Kemas',
                                data: fgTrend.karton,
                                borderColor: '#2e7d75',
                                backgroundColor: makeAreaGradient(ctx, '46, 125, 117'),
                                fill: true,
                                cubicInterpolationMode: 'monotone',
                                tension: 0.25,
                                borderWidth: 2.25,
                                pointRadius: 4,
                                pointHoverRadius: 6,
                                pointBackgroundColor: '#ffffff',
                                pointBorderColor: '#2e7d75',
                                pointBorderWidth: 2,
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            animation: { duration: 750, easing: 'easeOutQuart' },
                            layout: { padding: { top: 20, right: 10 } },
                            interaction: { mode: 'index', intersect: false },
                            onHover: (e, els) => { e.native.target.style.cursor = els.length ? 'pointer' : 'default'; },
                            onClick: (e, els) => {
                                if (els.length) drillToDateInTable(fgTrend.dates_fmt[els[0].index]);
                            },
                            plugins: {
                                legend: { display: false },
                                tooltip: {
                                    backgroundColor: '#0f172a',
                                    titleColor: '#ffffff',
                                    bodyColor: '#e2e8f0',
                                    footerColor: '#94a3b8',
                                    padding: 12,
                                    cornerRadius: 10,
                                    callbacks: {
                                        title: (items) => {
                                            const idx = items[0]?.dataIndex;
                                            if (idx === undefined) return '';
                                            const b = fgTrend.batches[idx] || 0;
                                            return `${fgTrend.dates_full[idx]} (${b} Batch)`;
                                        },
                                        label: (c) => ` Hasil Kemas: ${Number(c.raw).toLocaleString('id-ID', { maximumFractionDigits: 2 })} Karton`,
                                        afterBody: (items) => {
                                            const idx = items[0]?.dataIndex;
                                            if (idx === undefined) return [];
                                            const lines = [];
                                            const pcs = Number(fgTrend.pcs[idx] || 0);
                                            const trm = Number(fgTrend.terima[idx] || 0);
                                            if (pcs > 0) lines.push(`Setara Retail: ${pcs.toLocaleString('id-ID')} Pcs`);
                                            if (trm > 0) lines.push(`Terima Gudang: ${trm.toLocaleString('id-ID', { maximumFractionDigits: 2 })} Karton`);
                                            if (fgTrend.docs[idx]) lines.push(`Dokumen: ${fgTrend.docs[idx]}`);
                                            return lines;
                                        },
                                        footer: () => fgTrend.granularity === 'DAY' ? 'Klik titik untuk saring tabel tanggal ini' : 'Klik titik untuk saring tabel bulan ini'
                                    }
                                }
                            },
                            scales: {
                                x: { grid: { display: false }, border: { display: false }, ticks: { font: { size: 11 } } },
                                y: {
                                    beginAtZero: true,
                                    grace: '12%',
                                    grid: { color: '#f1f5f9' },
                                    border: { display: false },
                                    ticks: { font: { size: 11 }, maxTicksLimit: 5, callback: (v) => `${Number(v).toLocaleString('id-ID')} ktn` }
                                }
                            }
                        }
                    });
                }

                if (breakdownCanvas && fgProd.labels.length) {
                    new Chart(breakdownCanvas, {
                        type: 'doughnut',
                        data: {
                            labels: fgProd.labels,
                            datasets: [{
                                data: fgProd.values,
                                backgroundColor: SLATE_PALETTE,
                                borderColor: '#ffffff',
                                borderWidth: fgProd.labels.length > 10 ? 1 : 2,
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
                                        label: (ctx) => ` ${ctx.label}: ${Number(ctx.raw).toLocaleString('id-ID')} Ktn`
                                    }
                                }
                            }
                        }
                    });
                }
            }
        }

        window.openHpBreakdownModal = function () {
            const m = document.getElementById('hpBreakdownModal');
            if (m) m.style.display = 'flex';
            const s = document.getElementById('hpBreakdownSearch');
            if (s) { s.value = ''; window.filterHpBreakdownModal(''); }
        };
        window.closeHpBreakdownModal = function () {
            const m = document.getElementById('hpBreakdownModal');
            if (m) m.style.display = 'none';
        };
        window.filterHpBreakdownModal = function (q) {
            const term = (q || '').trim().toLowerCase();
            document.querySelectorAll('#hpBreakdownModalBody .hp-bd-row').forEach(el => {
                el.style.display = (!term || (el.dataset.name || '').includes(term)) ? '' : 'none';
            });
        };

        if (typeof Chart !== 'undefined') {
            initHpCharts();
        } else {
            const s = document.createElement('script');
            s.src = 'https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js';
            s.onload = initHpCharts;
            document.head.appendChild(s);
        }
    })();
</script>
@endsection

@extends('layouts.app')

@section('title', 'Matriks Hak Akses Peran - ERP PT Mirasa')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/master/barang/barang-index.css') }}?v={{ file_exists(public_path('css/master/barang/barang-index.css')) ? filemtime(public_path('css/master/barang/barang-index.css')) : time() }}">
    <style>
        .pm-layout {
            display: grid;
            grid-template-columns: 276px 1fr;
            gap: 1.25rem;
            align-items: start;
        }
        @media (max-width: 1024px) {
            .pm-layout {
                grid-template-columns: 1fr;
            }
        }

        /* Left Role Selector Panel */
        .pm-role-panel {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.02);
            overflow: hidden;
            position: sticky;
            top: 1rem;
        }
        .pm-role-panel-head {
            padding: 1rem 1.15rem;
            border-bottom: 1px solid #f1f5f9;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .pm-role-panel-title {
            font-size: 0.6875rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.07em;
            color: #64748b;
        }
        .pm-role-search-wrap {
            padding: 0.65rem 0.75rem 0.45rem;
            border-bottom: 1px solid #f1f5f9;
        }
        .pm-role-search-input {
            width: 100%;
            height: 34px;
            padding: 0 0.7rem 0 2rem;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            font-size: 0.775rem;
            color: #0f172a;
            background: #f8fafc;
            box-sizing: border-box;
            transition: all 0.14s ease;
        }
        .pm-role-search-input:focus {
            outline: none;
            background: #ffffff;
            border-color: #0f172a;
            box-shadow: 0 0 0 2px rgba(15, 23, 42, 0.08);
        }
        .pm-role-list {
            padding: 0.5rem;
            display: flex;
            flex-direction: column;
            gap: 0.2rem;
            max-height: calc(100vh - 300px);
            min-height: 220px;
            overflow-y: auto;
        }
        .pm-role-item {
            display: block;
            padding: 0.58rem 0.72rem;
            border-radius: 9px;
            text-decoration: none;
            color: #0f172a;
            transition: all 0.14s ease;
            border: 1px solid transparent;
        }
        .pm-role-item:hover {
            background: #f8fafc;
            border-color: #e2e8f0;
        }
        .pm-role-item.active {
            background: #0f172a;
            color: #ffffff;
            border-color: #0f172a;
        }
        .pm-role-item-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 0.5rem;
        }
        .pm-role-item-name {
            font-size: 0.8rem;
            font-weight: 600;
            line-height: 1.3;
        }
        .pm-role-item-code {
            font-size: 0.675rem;
            font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
            color: #64748b;
            margin-top: 2px;
        }
        .pm-role-item.active .pm-role-item-code {
            color: #94a3b8;
        }
        .pm-role-badge {
            font-size: 0.6875rem;
            font-weight: 700;
            padding: 0.14rem 0.48rem;
            border-radius: 9999px;
            background: #f1f5f9;
            color: #475569;
            white-space: nowrap;
            font-variant-numeric: tabular-nums;
            flex-shrink: 0;
        }
        .pm-role-item.active .pm-role-badge {
            background: rgba(255, 255, 255, 0.16);
            color: #ffffff;
        }
        .pm-superadmin-note {
            margin: 0.55rem;
            padding: 0.75rem 0.85rem;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            font-size: 0.725rem;
            color: #475569;
            line-height: 1.45;
        }

        /* Right Workspace */
        .pm-right-stack {
            display: flex;
            flex-direction: column;
            gap: 0.9rem;
        }
        .pm-toolbar-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.02);
            overflow: hidden;
        }
        .pm-active-header {
            padding: 1.15rem 1.35rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 0.75rem;
            background: #ffffff;
            border-bottom: 1px solid #f1f5f9;
        }
        .pm-filter-bar {
            padding: 0.75rem 1.35rem;
            background: #f8fafc;
            display: flex;
            align-items: center;
            gap: 0.6rem;
            flex-wrap: wrap;
        }
        .pm-filter-search {
            position: relative;
            flex: 1 1 280px;
            min-width: 220px;
        }
        .pm-filter-search svg {
            position: absolute;
            left: 0.75rem;
            top: 50%;
            transform: translateY(-50%);
            color: #94a3b8;
            pointer-events: none;
        }
        .pm-filter-input {
            width: 100%;
            height: 36px;
            padding: 0 0.85rem 0 2.25rem;
            font-size: 0.8125rem;
            color: #0f172a;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            box-sizing: border-box;
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }
        .pm-filter-input:focus {
            outline: none;
            border-color: #0f172a;
            box-shadow: 0 0 0 2px rgba(15, 23, 42, 0.08);
        }
        .pm-filter-select {
            height: 36px;
            padding: 0 2rem 0 0.75rem;
            font-size: 0.8125rem;
            font-weight: 500;
            color: #0f172a;
            background-color: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            min-width: 210px;
            cursor: pointer;
            transition: border-color 0.15s ease;
        }
        .pm-filter-select:focus {
            outline: none;
            border-color: #0f172a;
        }
        .pm-filter-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            height: 36px;
            padding: 0 0.9rem;
            font-size: 0.8125rem;
            font-weight: 600;
            color: #334155;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            cursor: pointer;
            white-space: nowrap;
            transition: all 0.14s ease;
        }
        .pm-filter-btn:hover {
            background: #f1f5f9;
            border-color: #94a3b8;
            color: #0f172a;
        }
        .pm-active-role-title {
            font-size: 1.1rem;
            font-weight: 700;
            color: #0f172a;
            margin: 0;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            flex-wrap: wrap;
        }
        .pm-role-chip {
            display: inline-block;
            padding: 0.18rem 0.52rem;
            border-radius: 6px;
            font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
            font-size: 0.7rem;
            font-weight: 700;
            background: #f1f5f9;
            color: #334155;
            border: 1px solid #e2e8f0;
        }
        .pm-unsaved-badge {
            display: none;
            align-items: center;
            gap: 0.35rem;
            font-size: 0.725rem;
            font-weight: 600;
            color: #b45309;
            background: #fffbeb;
            border: 1px solid #fde68a;
            padding: 0.28rem 0.7rem;
            border-radius: 9999px;
        }
        .pm-unsaved-badge.is-visible {
            display: inline-flex;
        }

        /* Filter Pills */
        .pm-filter-pills {
            display: flex;
            gap: 0.3rem;
            flex-wrap: wrap;
            align-items: center;
        }
        .pm-cat-pill {
            font-size: 0.74rem;
            font-weight: 600;
            padding: 0.34rem 0.75rem;
            border-radius: 9999px;
            border: 1px solid #e2e8f0;
            background: #ffffff;
            color: #475569;
            cursor: pointer;
            transition: all 0.14s ease;
        }
        .pm-cat-pill:hover {
            border-color: #94a3b8;
            color: #0f172a;
        }
        .pm-cat-pill.active {
            background: #0f172a;
            border-color: #0f172a;
            color: #ffffff;
        }

        /* Collapsible Module Group Cards */
        .pm-group-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            overflow: hidden;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.02);
            transition: border-color 0.15s ease;
        }
        .pm-group-card:hover {
            border-color: #cbd5e1;
        }
        .pm-group-header {
            padding: 0.95rem 1.25rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 1rem;
            cursor: pointer;
            user-select: none;
            background: #ffffff;
            transition: background 0.14s ease;
        }
        .pm-group-header:hover {
            background: #f8fafc;
        }
        .pm-group-left {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            min-width: 0;
        }
        .pm-group-chevron-wrap {
            width: 26px;
            height: 26px;
            border-radius: 7px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: #475569;
            flex-shrink: 0;
            transition: transform 0.18s ease, background 0.14s ease;
        }
        .pm-group-card.is-collapsed .pm-group-chevron-wrap svg {
            transform: rotate(-90deg);
        }
        .pm-group-chevron-wrap svg {
            transition: transform 0.18s ease;
        }
        .pm-group-title {
            font-size: 0.875rem;
            font-weight: 700;
            color: #0f172a;
            line-height: 1.3;
        }
        .pm-group-desc {
            font-size: 0.75rem;
            color: #64748b;
            margin-top: 1px;
            line-height: 1.35;
        }
        .pm-group-right {
            display: flex;
            align-items: center;
            gap: 0.85rem;
            flex-shrink: 0;
        }
        .pm-group-stat {
            font-size: 0.725rem;
            font-weight: 700;
            padding: 0.2rem 0.6rem;
            border-radius: 9999px;
            background: #f1f5f9;
            color: #475569;
            font-variant-numeric: tabular-nums;
            white-space: nowrap;
        }
        .pm-group-stat.has-active {
            background: #0f172a;
            color: #ffffff;
        }

        /* Modern Toggle Switch for Group Master */
        .pm-switch {
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            cursor: pointer;
            font-size: 0.75rem;
            font-weight: 600;
            color: #475569;
        }
        .pm-switch input {
            position: absolute;
            opacity: 0;
            width: 0;
            height: 0;
        }
        .pm-switch-track {
            width: 34px;
            height: 19px;
            border-radius: 9999px;
            background: #cbd5e1;
            position: relative;
            transition: background 0.18s ease;
            flex-shrink: 0;
        }
        .pm-switch-track::after {
            content: '';
            position: absolute;
            top: 2px;
            left: 2px;
            width: 15px;
            height: 15px;
            border-radius: 50%;
            background: #ffffff;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.15);
            transition: transform 0.18s ease;
        }
        .pm-switch input:checked + .pm-switch-track {
            background: #0f172a;
        }
        .pm-switch input:checked + .pm-switch-track::after {
            transform: translateX(15px);
        }

        /* Clean Checkbox Table Inside Expanded Card */
        .pm-group-body {
            border-top: 1px solid #f1f5f9;
            overflow-x: auto;
        }
        .pm-group-card.is-collapsed .pm-group-body {
            display: none;
        }
        .pm-inner-table {
            width: 100%;
            border-collapse: collapse;
        }
        .pm-inner-table thead th {
            background: #f8fafc;
            font-size: 0.6875rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #64748b;
            padding: 0.55rem 0.75rem;
            border-bottom: 1px solid #e2e8f0;
            text-align: left;
        }
        .pm-inner-table thead th:first-child {
            padding-left: 1.25rem;
        }
        .pm-inner-table thead th.pm-col-cb,
        .pm-inner-table tbody td.pm-col-cb {
            text-align: center;
            width: 78px;
        }
        .pm-inner-table thead th.pm-col-special,
        .pm-inner-table tbody td.pm-col-special {
            width: 195px;
            padding-right: 1.25rem;
        }
        .pm-inner-table tbody td {
            padding: 0.8rem 0.75rem;
            border-bottom: 1px solid #f1f5f9;
            vertical-align: middle;
        }
        .pm-inner-table tbody td:first-child {
            padding-left: 1.25rem;
        }
        .pm-inner-table tbody tr:last-child td {
            border-bottom: none;
        }
        .pm-inner-table tbody tr:hover td {
            background: #fafbfc;
        }
        .pm-feature-name {
            font-size: 0.84rem;
            font-weight: 600;
            color: #0f172a;
            line-height: 1.35;
        }
        .pm-feature-desc {
            font-size: 0.74rem;
            color: #64748b;
            margin-top: 2px;
            line-height: 1.4;
        }
        .pm-cb {
            width: 17px;
            height: 17px;
            accent-color: #0f172a;
            cursor: pointer;
            margin: 0;
        }
        .pm-special-label {
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            font-size: 0.775rem;
            font-weight: 600;
            color: #334155;
            cursor: pointer;
            user-select: none;
        }
        .pm-dash {
            color: #cbd5e1;
            font-size: 0.875rem;
        }

        /* Modern Obsidian Slate Confirmation Modal */
        .pm-confirm-backdrop {
            position: fixed;
            inset: 0;
            z-index: 99998;
            background: rgba(15, 23, 42, 0.52);
            backdrop-filter: blur(5px);
            -webkit-backdrop-filter: blur(5px);
            display: none;
            align-items: center;
            justify-content: center;
            padding: 1rem;
            opacity: 0;
            transition: opacity 0.16s ease;
        }
        .pm-confirm-backdrop.is-open {
            display: flex;
            opacity: 1;
        }
        .pm-confirm-dialog {
            width: 100%;
            max-width: 500px;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            box-shadow: 0 24px 60px -12px rgba(15, 23, 42, 0.28);
            overflow: hidden;
            transform: translateY(6px) scale(0.985);
            transition: transform 0.18s cubic-bezier(0.16, 1, 0.3, 1);
        }
        .pm-confirm-backdrop.is-open .pm-confirm-dialog {
            transform: translateY(0) scale(1);
        }
        .pm-confirm-head {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 0.85rem;
            padding: 1.2rem 1.35rem 1rem;
            border-bottom: 1px solid #f1f5f9;
        }
        .pm-confirm-head-left {
            display: flex;
            align-items: flex-start;
            gap: 0.85rem;
            min-width: 0;
        }
        .pm-confirm-icon {
            width: 40px;
            height: 40px;
            border-radius: 11px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            color: #0f172a;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .pm-confirm-icon.is-warning {
            background: #fffbeb;
            border-color: #fde68a;
            color: #d97706;
        }
        .pm-confirm-title {
            margin: 0;
            font-size: 1rem;
            font-weight: 800;
            color: #0f172a;
            letter-spacing: -0.015em;
            line-height: 1.3;
        }
        .pm-confirm-sub {
            margin: 0.2rem 0 0;
            font-size: 0.8rem;
            color: #64748b;
            line-height: 1.45;
        }
        .pm-confirm-close {
            width: 30px;
            height: 30px;
            border-radius: 8px;
            border: 1px solid transparent;
            background: transparent;
            color: #94a3b8;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.14s ease;
            flex-shrink: 0;
        }
        .pm-confirm-close:hover {
            background: #f1f5f9;
            color: #0f172a;
        }
        .pm-confirm-body {
            padding: 1.1rem 1.35rem 1.2rem;
            display: flex;
            flex-direction: column;
            gap: 0.9rem;
        }
        .pm-confirm-role-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
            padding: 0.65rem 0.9rem;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
        }
        .pm-confirm-role-name {
            font-size: 0.84rem;
            font-weight: 700;
            color: #0f172a;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .pm-confirm-role-code {
            font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
            font-size: 0.7rem;
            font-weight: 700;
            color: #475569;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            padding: 0.18rem 0.5rem;
            flex-shrink: 0;
        }
        .pm-confirm-stats {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 0.6rem;
        }
        .pm-confirm-stat {
            padding: 0.7rem 0.8rem;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            background: #ffffff;
        }
        .pm-confirm-stat-label {
            font-size: 0.68rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: #64748b;
        }
        .pm-confirm-stat-val {
            margin-top: 0.25rem;
            font-size: 1.05rem;
            font-weight: 800;
            color: #0f172a;
            font-variant-numeric: tabular-nums;
            line-height: 1.2;
        }
        .pm-confirm-stat-val.is-add { color: #059669; }
        .pm-confirm-stat-val.is-rem { color: #dc2626; }
        .pm-confirm-diff-wrap {
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            overflow: hidden;
        }
        .pm-confirm-diff-head {
            padding: 0.45rem 0.8rem;
            background: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
            font-size: 0.7rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: #64748b;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .pm-confirm-diff-list {
            max-height: 150px;
            overflow-y: auto;
            padding: 0.4rem 0.55rem;
            display: flex;
            flex-direction: column;
            gap: 0.25rem;
            background: #ffffff;
        }
        .pm-confirm-diff-item {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.32rem 0.45rem;
            border-radius: 7px;
            font-size: 0.775rem;
            color: #334155;
        }
        .pm-confirm-diff-item:hover {
            background: #f8fafc;
        }
        .pm-diff-tag {
            width: 18px;
            height: 18px;
            border-radius: 5px;
            font-size: 0.72rem;
            font-weight: 800;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .pm-diff-tag.is-add {
            background: #ecfdf5;
            color: #059669;
            border: 1px solid #a7f3d0;
        }
        .pm-diff-tag.is-rem {
            background: #fef2f2;
            color: #dc2626;
            border: 1px solid #fecaca;
        }
        .pm-confirm-note {
            display: flex;
            align-items: flex-start;
            gap: 0.55rem;
            padding: 0.65rem 0.85rem;
            border-radius: 10px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            font-size: 0.76rem;
            color: #475569;
            line-height: 1.45;
        }
        .pm-confirm-note.is-warning {
            background: #fffbeb;
            border-color: #fde68a;
            color: #92400e;
        }
        .pm-confirm-foot {
            padding: 0.9rem 1.35rem;
            background: #f8fafc;
            border-top: 1px solid #e2e8f0;
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 0.6rem;
        }
    </style>
@endpush

@section('content')
@php
    $totalAllPerms = count(\App\Services\Auth\PermissionService::getAllPermissionKeys());
    $activeRoleData = ($selectedRoleCd && isset($matrix[$selectedRoleCd])) ? $matrix[$selectedRoleCd] : null;
    $activePermsMap = $activeRoleData['permissions'] ?? [];
    $activeAllowedCount = collect($activePermsMap)->filter(fn($v) => !empty($v))->count();

    $stripEmoji = static function (?string $text): string {
        $cleaned = preg_replace('/[\x{1F300}-\x{1FAFF}\x{2600}-\x{27BF}\x{FE0F}]/u', '', (string) $text);
        return trim(preg_replace('/\s+/', ' ', (string) $cleaned));
    };

    $shortActionLabel = static function (string $actType, string $fullLabel): string {
        return match ($actType) {
            'view'   => 'Lihat',
            'create' => 'Tambah',
            'edit'   => 'Edit',
            'delete' => 'Hapus',
            default  => $fullLabel,
        };
    };
@endphp

<div class="brg-page-wrapper">
    {{-- 1. TOP HEADER --}}
    <div class="brg-top-header">
        <div>
            <div class="brg-header-kicker">Master &amp; Sistem</div>
            <h1 class="brg-header-title">Matriks Hak Akses Peran</h1>
            <p class="brg-header-subtitle">
                Pilih peran di panel kiri, lalu aktifkan atau nonaktifkan izin setiap modul dengan satu klik.
            </p>
        </div>
    </div>

    {{-- 2. TWO-PANEL MASTER-DETAIL --}}
    <div class="pm-layout">
        {{-- LEFT PANEL: ROLE SELECTOR --}}
        <aside class="pm-role-panel" aria-label="Daftar Peran">
            <div class="pm-role-panel-head">
                <span class="pm-role-panel-title">Daftar Peran</span>
                <span class="pm-role-badge">{{ count($matrix) }} peran</span>
            </div>

            <div class="pm-role-search-wrap">
                <div style="position: relative;">
                    <svg width="14" height="14" fill="none" stroke="#94a3b8" viewBox="0 0 24 24" style="position: absolute; left: 0.6rem; top: 50%; transform: translateY(-50%); pointer-events: none;">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                    <input type="text"
                           id="pmRoleSearchInput"
                           class="pm-role-search-input"
                           placeholder="Cari peran..."
                           autocomplete="off"
                           oninput="filterRoleSidebar(this.value)">
                </div>
            </div>

            <div class="pm-role-list" id="pmRoleList">
                @foreach ($matrix as $roleCd => $roleData)
                    @php
                        $isSelected = $roleCd === $selectedRoleCd;
                        $roleAllowedCnt = collect($roleData['permissions'] ?? [])->filter(fn($v) => !empty($v))->count();
                    @endphp
                    <a href="{{ route('admin.users.permissions', ['role' => $roleCd]) }}"
                       class="pm-role-item {{ $isSelected ? 'active' : '' }}"
                       data-role-search="{{ strtolower($roleData['name'] . ' ' . $roleCd) }}"
                       onclick="return confirmSwitchRole(event, this.href)">
                        <div class="pm-role-item-top">
                            <div style="min-width: 0;">
                                <div class="pm-role-item-name">{{ $roleData['name'] }}</div>
                                <div class="pm-role-item-code">{{ $roleCd }}</div>
                            </div>
                            <span class="pm-role-badge" @if($isSelected) id="sidebarActiveRoleCount" @endif>
                                {{ $roleAllowedCnt }}/{{ $totalAllPerms }}
                            </span>
                        </div>
                    </a>
                @endforeach
            </div>

            <div class="pm-superadmin-note">
                <strong>Super Administrator</strong> otomatis memiliki akses penuh ke seluruh {{ $totalAllPerms }} izin sistem.
            </div>
        </aside>

        {{-- RIGHT PANEL: MODERN COLLAPSIBLE MODULE CARDS + ACTION PILL TOGGLES --}}
        @if ($activeRoleData)
            <form id="formSingleRolePermissions" action="{{ route('admin.users.permissions.update') }}" method="POST" class="pm-right-stack">
                @csrf
                <input type="hidden" name="single_role" value="{{ $selectedRoleCd }}">
                <input type="hidden" name="redirect_to" value="permissions">

                {{-- Toolbar Card --}}
                <div class="pm-toolbar-card">
                    <div class="pm-active-header">
                        <div>
                            <h2 class="pm-active-role-title">
                                <span>{{ $activeRoleData['name'] }}</span>
                                <span class="pm-role-chip">{{ $selectedRoleCd }}</span>
                            </h2>
                            <div style="font-size: 0.775rem; color: #64748b; margin-top: 0.25rem;">
                                Aktif: <strong id="activePermCounter" style="color: #0f172a;">{{ $activeAllowedCount }}</strong> dari {{ $totalAllPerms }} izin operasional
                            </div>
                        </div>
                        <div style="display: flex; align-items: center; gap: 0.55rem; flex-wrap: wrap;">
                            <span id="pmUnsavedBadge" class="pm-unsaved-badge">Belum disimpan</span>
                            <a href="{{ route('admin.users.permissions', ['role' => $selectedRoleCd]) }}" class="btn-pill-outline">Reset</a>
                            <button type="submit" id="btnSaveRolePerms" class="btn-pill-dark">
                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                <span id="btnSaveRolePermsLabel">Simpan Izin Peran</span>
                            </button>
                        </div>
                    </div>

                    <div class="pm-filter-bar">
                        <div class="pm-filter-search">
                            <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                            </svg>
                            <input type="text"
                                   id="pmFeatureSearch"
                                   placeholder="Cari nama fitur atau modul operasional..."
                                   class="pm-filter-input"
                                   autocomplete="off"
                                   oninput="applyMatrixFilters()">
                        </div>

                        <select id="pmCatSelect" class="pm-filter-select" onchange="selectMatrixCategory(this.value)">
                            <option value="ALL">Semua Modul ({{ count($modules) }})</option>
                            @foreach ($modules as $groupKey => $group)
                                @php
                                    $catKey = $group['group_key'] ?? $groupKey;
                                @endphp
                                <option value="{{ $catKey }}">{{ $stripEmoji($group['group_title'] ?? $catKey) }}</option>
                            @endforeach
                        </select>

                        <button type="button" id="btnToggleAllGroups" class="pm-filter-btn" onclick="toggleAllGroupsSmart()">
                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 8h16M4 16h16"/>
                            </svg>
                            <span id="btnToggleAllGroupsLabel">Buka Semua</span>
                        </button>
                    </div>
                </div>

                {{-- Module Group Accordion Cards --}}
                <div id="pmGroupsContainer" style="display: flex; flex-direction: column; gap: 0.75rem;">
                    @foreach ($modules as $groupKey => $group)
                        @php
                            $catKey = $group['group_key'] ?? $groupKey;
                            $cleanGroupTitle = $stripEmoji($group['group_title'] ?? $groupKey);
                            $cleanGroupDesc = $stripEmoji($group['group_desc'] ?? '');
                            $groupPermKeys = [];
                            foreach ($group['modules'] ?? [] as $mItem) {
                                foreach ($mItem['actions'] ?? [] as $aItem) {
                                    $groupPermKeys[] = $aItem['key'];
                                }
                            }
                            $groupTotal = count($groupPermKeys);
                            $groupActive = collect($groupPermKeys)->filter(fn($k) => !empty($activePermsMap[$k]))->count();
                        @endphp

                        <section class="pm-group-card is-collapsed" data-cat="{{ $catKey }}">
                            <div class="pm-group-header" onclick="toggleGroupAccordion('{{ $catKey }}')">
                                <div class="pm-group-left">
                                    <span class="pm-group-chevron-wrap">
                                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                                        </svg>
                                    </span>
                                    <div style="min-width: 0;">
                                        <div class="pm-group-title">{{ $cleanGroupTitle }}</div>
                                        @if ($cleanGroupDesc !== '')
                                            <div class="pm-group-desc">{{ $cleanGroupDesc }}</div>
                                        @endif
                                    </div>
                                </div>

                                <div class="pm-group-right">
                                    <span class="pm-group-stat {{ $groupActive > 0 ? 'has-active' : '' }}" data-group-stat="{{ $catKey }}">
                                        {{ $groupActive }}/{{ $groupTotal }} aktif
                                    </span>
                                    <label class="pm-switch" onclick="event.stopPropagation()" title="Aktifkan atau nonaktifkan seluruh izin pada grup ini">
                                        <input type="checkbox"
                                               class="pm-group-master-cb"
                                               data-group="{{ $catKey }}"
                                               {{ $groupTotal > 0 && $groupActive === $groupTotal ? 'checked' : '' }}
                                               onchange="toggleGroupPermissions('{{ $catKey }}', this.checked)">
                                        <span class="pm-switch-track"></span>
                                    </label>
                                </div>
                            </div>

                            <div class="pm-group-body">
                                <table class="pm-inner-table">
                                    <thead>
                                        <tr>
                                            <th>Fitur Operasional</th>
                                            <th class="pm-col-cb">Lihat</th>
                                            <th class="pm-col-cb">Tambah</th>
                                            <th class="pm-col-cb">Edit</th>
                                            <th class="pm-col-cb">Hapus</th>
                                            <th class="pm-col-special">Aksi Khusus</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($group['modules'] ?? [] as $subKey => $subMod)
                                            @php
                                                $actions = $subMod['actions'] ?? [];
                                                $cleanModLabel = $stripEmoji($subMod['label'] ?? $subKey);
                                                $cleanModDesc = $stripEmoji($subMod['desc'] ?? '');
                                                $specialActions = collect($actions)->except(['view', 'create', 'edit', 'delete']);
                                                $searchHaystack = strtolower($cleanGroupTitle . ' ' . $cleanModLabel . ' ' . $cleanModDesc);
                                            @endphp
                                            <tr class="pm-feature-row" data-cat="{{ $catKey }}" data-search="{{ $searchHaystack }}">
                                                <td>
                                                    <div class="pm-feature-name">{{ $cleanModLabel }}</div>
                                                    <div class="pm-feature-desc">{{ $cleanModDesc }}</div>
                                                </td>

                                                @foreach (['view', 'create', 'edit', 'delete'] as $stdAct)
                                                    <td class="pm-col-cb">
                                                        @if (isset($actions[$stdAct]))
                                                            @php
                                                                $permKey = $actions[$stdAct]['key'];
                                                                $isChecked = !empty($activePermsMap[$permKey]);
                                                            @endphp
                                                            <input type="checkbox"
                                                                   class="pm-cb pm-perm-cb"
                                                                   name="permissions[]"
                                                                   value="{{ $permKey }}"
                                                                   data-group="{{ $catKey }}"
                                                                   data-action-type="{{ $stdAct }}"
                                                                   title="{{ $actions[$stdAct]['label'] }}"
                                                                   {{ $isChecked ? 'checked' : '' }}
                                                                   onchange="onPermissionCheckboxChange(this)">
                                                        @else
                                                            <span class="pm-dash">&mdash;</span>
                                                        @endif
                                                    </td>
                                                @endforeach

                                                <td class="pm-col-special">
                                                    @if ($specialActions->isNotEmpty())
                                                        <div style="display: flex; flex-direction: column; gap: 0.35rem;">
                                                            @foreach ($specialActions as $spType => $spAct)
                                                                @php
                                                                    $spKey = $spAct['key'];
                                                                    $spChecked = !empty($activePermsMap[$spKey]);
                                                                @endphp
                                                                <label class="pm-special-label">
                                                                    <input type="checkbox"
                                                                           class="pm-cb pm-perm-cb"
                                                                           name="permissions[]"
                                                                           value="{{ $spKey }}"
                                                                           data-group="{{ $catKey }}"
                                                                           data-action-type="special"
                                                                           {{ $spChecked ? 'checked' : '' }}
                                                                           onchange="onPermissionCheckboxChange(this)">
                                                                    <span>{{ $spAct['label'] }}</span>
                                                                </label>
                                                            @endforeach
                                                        </div>
                                                    @else
                                                        <span class="pm-dash">&mdash;</span>
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </section>
                    @endforeach
                </div>
            </form>
        @else
            <div class="brg-main-card" style="padding: 3rem 1.5rem; text-align: center; color: #64748b;">
                Belum ada peran non-Superadmin yang terdaftar. Tambahkan peran terlebih dahulu di menu <a href="{{ route('admin.roles.index') }}" style="color: #0f172a; font-weight: 600;">Manajemen Peran</a>.
            </div>
        @endif
    </div>
</div>

{{-- MODERN CONFIRMATION MODAL (OBSIDIAN SLATE ENTERPRISE) --}}
<div id="pmConfirmBackdrop" class="pm-confirm-backdrop" role="dialog" aria-modal="true" aria-labelledby="pmConfirmTitle">
    <div class="pm-confirm-dialog">
        <div class="pm-confirm-head">
            <div class="pm-confirm-head-left">
                <div id="pmConfirmIcon" class="pm-confirm-icon">
                    <svg width="19" height="19" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                    </svg>
                </div>
                <div style="min-width: 0;">
                    <h3 id="pmConfirmTitle" class="pm-confirm-title">Konfirmasi Simpan Izin Peran</h3>
                    <p id="pmConfirmSubtitle" class="pm-confirm-sub">Tinjau ringkasan perubahan hak akses sebelum diterapkan.</p>
                </div>
            </div>
            <button type="button" class="pm-confirm-close" onclick="closePmConfirmModal()" aria-label="Tutup dialog">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <div class="pm-confirm-body">
            <div class="pm-confirm-role-bar">
                <span id="pmConfirmRoleName" class="pm-confirm-role-name"></span>
                <span id="pmConfirmRoleCode" class="pm-confirm-role-code"></span>
            </div>

            <div id="pmConfirmStats" class="pm-confirm-stats">
                <div class="pm-confirm-stat">
                    <div class="pm-confirm-stat-label">Ditambahkan</div>
                    <div id="pmConfirmAddedVal" class="pm-confirm-stat-val">0</div>
                </div>
                <div class="pm-confirm-stat">
                    <div class="pm-confirm-stat-label">Dicabut</div>
                    <div id="pmConfirmRemovedVal" class="pm-confirm-stat-val">0</div>
                </div>
                <div class="pm-confirm-stat">
                    <div class="pm-confirm-stat-label">Total Aktif</div>
                    <div id="pmConfirmTotalVal" class="pm-confirm-stat-val">0 / {{ $totalAllPerms }}</div>
                </div>
            </div>

            <div id="pmConfirmDiffWrap" class="pm-confirm-diff-wrap" style="display: none;">
                <div class="pm-confirm-diff-head">
                    <span>Rincian Perubahan</span>
                    <span id="pmConfirmDiffCount">0 perubahan</span>
                </div>
                <div id="pmConfirmDiffList" class="pm-confirm-diff-list"></div>
            </div>

            <div id="pmConfirmNote" class="pm-confirm-note">
                <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="flex-shrink: 0; margin-top: 1px;" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <span id="pmConfirmNoteText">Perubahan hak akses akan langsung berlaku untuk seluruh pengguna dengan peran ini.</span>
            </div>
        </div>

        <div class="pm-confirm-foot">
            <button type="button" class="btn-pill-outline" onclick="closePmConfirmModal()">Periksa Kembali</button>
            <button type="button" id="pmConfirmOkBtn" class="btn-pill-dark">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                </svg>
                <span id="pmConfirmOkText">Ya, Simpan Izin Peran</span>
            </button>
        </div>
    </div>
</div>

<script>
    let pmCurrentCat = 'ALL';
    let pmHasUnsavedChanges = false;
    let pmIsSubmitting = false;
    let pmConfirmedSubmit = false;
    let pmInitialKeys = [];
    let pmInitialSignature = '';
    let pmActiveConfirmHandler = null;
    const pmTotalPerms = {{ $totalAllPerms }};
    const pmActiveRoleName = @json($activeRoleData['name'] ?? '');
    const pmActiveRoleCode = @json($selectedRoleCd ?? '');
    const pmExpandedGroups = new Set();

    function getPermReadableLabel(permKey) {
        const cb = document.querySelector('.pm-perm-cb[value="' + permKey + '"]');
        if (!cb) return permKey;
        const row = cb.closest('.pm-feature-row');
        const feat = row ? (row.querySelector('.pm-feature-name')?.textContent || '').trim() : '';
        const actType = cb.getAttribute('data-action-type');
        let actLabel = cb.getAttribute('title') || '';
        if (actType === 'view') actLabel = 'Lihat';
        else if (actType === 'create') actLabel = 'Tambah';
        else if (actType === 'edit') actLabel = 'Edit';
        else if (actType === 'delete') actLabel = 'Hapus';
        else if (actType === 'special') {
            actLabel = (cb.closest('label')?.querySelector('span')?.textContent || actLabel).trim();
        }
        return feat ? (feat + ' — ' + actLabel) : (actLabel || permKey);
    }

    function escapeHtmlText(str) {
        const div = document.createElement('div');
        div.textContent = str == null ? '' : String(str);
        return div.innerHTML;
    }

    function closePmConfirmModal() {
        const bd = document.getElementById('pmConfirmBackdrop');
        if (bd) bd.classList.remove('is-open');
        pmActiveConfirmHandler = null;
    }

    function openPmConfirmModal(opts) {
        const bd = document.getElementById('pmConfirmBackdrop');
        if (!bd) {
            if (typeof opts?.onConfirm === 'function') opts.onConfirm();
            return;
        }

        const isWarning = !!opts.isWarning;
        document.getElementById('pmConfirmTitle').textContent = opts.title || 'Konfirmasi Simpan Izin Peran';
        document.getElementById('pmConfirmSubtitle').textContent = opts.subtitle || '';
        document.getElementById('pmConfirmRoleName').textContent = pmActiveRoleName;
        document.getElementById('pmConfirmRoleCode').textContent = pmActiveRoleCode;

        const iconEl = document.getElementById('pmConfirmIcon');
        iconEl.classList.toggle('is-warning', isWarning);

        const statsEl = document.getElementById('pmConfirmStats');
        if (opts.showStats === false) {
            statsEl.style.display = 'none';
        } else {
            statsEl.style.display = 'grid';
            const addVal = document.getElementById('pmConfirmAddedVal');
            const remVal = document.getElementById('pmConfirmRemovedVal');
            const totVal = document.getElementById('pmConfirmTotalVal');

            const added = opts.addedKeys?.length || 0;
            const removed = opts.removedKeys?.length || 0;
            addVal.textContent = added > 0 ? ('+' + added) : '0';
            addVal.className = 'pm-confirm-stat-val' + (added > 0 ? ' is-add' : '');
            remVal.textContent = removed > 0 ? ('-' + removed) : '0';
            remVal.className = 'pm-confirm-stat-val' + (removed > 0 ? ' is-rem' : '');
            totVal.textContent = (opts.totalActive ?? 0) + ' / ' + pmTotalPerms;
        }

        const diffWrap = document.getElementById('pmConfirmDiffWrap');
        const diffList = document.getElementById('pmConfirmDiffList');
        const diffCount = document.getElementById('pmConfirmDiffCount');
        const addedKeys = opts.addedKeys || [];
        const removedKeys = opts.removedKeys || [];
        const totalDiff = addedKeys.length + removedKeys.length;

        if (opts.showStats !== false && totalDiff > 0) {
            diffWrap.style.display = 'block';
            diffCount.textContent = totalDiff + ' perubahan';
            const itemsHtml = [
                ...addedKeys.map(k => '<div class="pm-confirm-diff-item"><span class="pm-diff-tag is-add">+</span><span>' + escapeHtmlText(getPermReadableLabel(k)) + '</span></div>'),
                ...removedKeys.map(k => '<div class="pm-confirm-diff-item"><span class="pm-diff-tag is-rem">&minus;</span><span>' + escapeHtmlText(getPermReadableLabel(k)) + '</span></div>'),
            ];
            diffList.innerHTML = itemsHtml.join('');
        } else {
            diffWrap.style.display = 'none';
            diffList.innerHTML = '';
        }

        const noteEl = document.getElementById('pmConfirmNote');
        noteEl.classList.toggle('is-warning', isWarning);
        document.getElementById('pmConfirmNoteText').textContent = opts.note || '';

        const okBtn = document.getElementById('pmConfirmOkBtn');
        document.getElementById('pmConfirmOkText').textContent = opts.confirmLabel || 'Ya, Simpan Izin Peran';
        okBtn.style.background = isWarning ? '#d97706' : '#0f172a';
        okBtn.style.borderColor = isWarning ? '#d97706' : '#0f172a';

        pmActiveConfirmHandler = typeof opts.onConfirm === 'function' ? opts.onConfirm : null;
        bd.classList.add('is-open');
        setTimeout(() => { try { okBtn.focus(); } catch (e) {} }, 25);
    }

    function getCurrentPermsArray() {
        return Array.from(document.querySelectorAll('.pm-perm-cb:checked'))
            .map(cb => cb.value)
            .sort();
    }

    function getCurrentPermsSignature() {
        return getCurrentPermsArray().join(',');
    }

    function syncUnsavedState() {
        pmHasUnsavedChanges = getCurrentPermsSignature() !== pmInitialSignature;
        const badge = document.getElementById('pmUnsavedBadge');
        if (badge) badge.classList.toggle('is-visible', pmHasUnsavedChanges);
    }

    function toggleGroupAccordion(catKey) {
        if (pmExpandedGroups.has(catKey)) {
            pmExpandedGroups.delete(catKey);
        } else {
            pmExpandedGroups.add(catKey);
        }
        applyMatrixFilters();
    }

    function toggleAllGroupsSmart() {
        const cards = Array.from(document.querySelectorAll('#pmGroupsContainer .pm-group-card'));
        const allOpen = cards.length > 0 && cards.every(c => !c.classList.contains('is-collapsed'));
        setAllGroupsExpanded(!allOpen);
    }

    function syncToggleAllBtnLabel() {
        const lbl = document.getElementById('btnToggleAllGroupsLabel');
        if (!lbl) return;
        const cards = Array.from(document.querySelectorAll('#pmGroupsContainer .pm-group-card')).filter(c => c.style.display !== 'none');
        const allOpen = cards.length > 0 && cards.every(c => !c.classList.contains('is-collapsed'));
        lbl.textContent = allOpen ? 'Tutup Semua' : 'Buka Semua';
    }

    function setAllGroupsExpanded(expand) {
        document.querySelectorAll('#pmGroupsContainer .pm-group-card').forEach(card => {
            const cat = card.getAttribute('data-cat');
            if (expand) pmExpandedGroups.add(cat);
            else pmExpandedGroups.delete(cat);
        });
        applyMatrixFilters();
    }

    function selectMatrixCategory(catKey) {
        pmCurrentCat = catKey || 'ALL';
        if (pmCurrentCat !== 'ALL') {
            pmExpandedGroups.add(pmCurrentCat);
        }
        applyMatrixFilters();
    }

    function applyMatrixFilters() {
        const q = (document.getElementById('pmFeatureSearch')?.value || '').trim().toLowerCase();
        const isSearching = q.length > 0;

        document.querySelectorAll('#pmGroupsContainer .pm-group-card').forEach(card => {
            const cat = card.getAttribute('data-cat');
            const matchCat = (pmCurrentCat === 'ALL' || cat === pmCurrentCat);
            let visibleFeatures = 0;

            card.querySelectorAll('.pm-feature-row').forEach(row => {
                const hay = row.getAttribute('data-search') || '';
                const showRow = matchCat && (!isSearching || hay.includes(q));
                row.style.display = showRow ? '' : 'none';
                if (showRow) visibleFeatures++;
            });

            const showCard = matchCat && visibleFeatures > 0;
            card.style.display = showCard ? '' : 'none';
            const isExpanded = isSearching || pmCurrentCat !== 'ALL' || pmExpandedGroups.has(cat);
            card.classList.toggle('is-collapsed', !isExpanded);
        });

        syncToggleAllBtnLabel();
    }

    function syncGroupStates() {
        document.querySelectorAll('.pm-group-master-cb').forEach(masterCb => {
            const grp = masterCb.getAttribute('data-group');
            const boxes = Array.from(document.querySelectorAll('.pm-perm-cb[data-group="' + grp + '"]'));
            if (boxes.length === 0) return;
            const checkedCount = boxes.filter(b => b.checked).length;
            masterCb.checked = checkedCount === boxes.length;

            const statEl = document.querySelector('[data-group-stat="' + grp + '"]');
            if (statEl) {
                statEl.textContent = checkedCount + '/' + boxes.length + ' aktif';
                statEl.classList.toggle('has-active', checkedCount > 0);
            }
        });
    }

    function filterRoleSidebar(keyword) {
        const q = (keyword || '').trim().toLowerCase();
        document.querySelectorAll('#pmRoleList .pm-role-item').forEach(item => {
            const hay = item.getAttribute('data-role-search') || '';
            item.style.display = (!q || hay.includes(q)) ? '' : 'none';
        });
    }

    function updatePermCounters() {
        const checked = document.querySelectorAll('.pm-perm-cb:checked').length;
        const mainCounter = document.getElementById('activePermCounter');
        const sideCounter = document.getElementById('sidebarActiveRoleCount');
        if (mainCounter) mainCounter.textContent = checked;
        if (sideCounter) sideCounter.textContent = checked + '/' + pmTotalPerms;
    }

    function markUnsaved() {
        syncUnsavedState();
    }

    function enforceRowViewDependency(changedCb) {
        if (!changedCb) return;
        const row = changedCb.closest('.pm-feature-row');
        if (!row) return;

        const actionType = changedCb.getAttribute('data-action-type');
        const viewCb = row.querySelector('.pm-perm-cb[data-action-type="view"]');
        if (!viewCb) return;

        if (actionType !== 'view' && changedCb.checked && !viewCb.checked) {
            viewCb.checked = true;
        } else if (actionType === 'view' && !changedCb.checked) {
            row.querySelectorAll('.pm-perm-cb').forEach(cb => {
                if (cb !== viewCb) cb.checked = false;
            });
        }
    }

    function onPermissionCheckboxChange(changedCb) {
        enforceRowViewDependency(changedCb);
        syncGroupStates();
        updatePermCounters();
        syncUnsavedState();
    }

    function toggleGroupPermissions(groupKey, isChecked) {
        document.querySelectorAll('.pm-perm-cb[data-group="' + groupKey + '"]').forEach(cb => {
            cb.checked = isChecked;
        });
        syncGroupStates();
        updatePermCounters();
        syncUnsavedState();
    }

    function confirmSwitchRole(e, href) {
        if (!pmHasUnsavedChanges) return true;
        e.preventDefault();
        openPmConfirmModal({
            title: 'Pindah Peran Tanpa Menyimpan?',
            subtitle: 'Perubahan hak akses pada peran saat ini belum disimpan.',
            confirmLabel: 'Ya, Pindah Peran',
            isWarning: true,
            showStats: false,
            note: 'Jika Anda melanjutkan, perubahan centang yang belum disimpan akan dibatalkan.',
            onConfirm: function () {
                pmHasUnsavedChanges = false;
                window.location.href = href;
            }
        });
        return false;
    }

    document.addEventListener('DOMContentLoaded', function () {
        pmInitialKeys = getCurrentPermsArray();
        pmInitialSignature = pmInitialKeys.join(',');
        syncGroupStates();
        syncUnsavedState();

        const bd = document.getElementById('pmConfirmBackdrop');
        if (bd) {
            bd.addEventListener('click', function (e) {
                if (e.target === bd) closePmConfirmModal();
            });
        }
        const okBtn = document.getElementById('pmConfirmOkBtn');
        if (okBtn) {
            okBtn.addEventListener('click', function () {
                const cb = pmActiveConfirmHandler;
                closePmConfirmModal();
                if (typeof cb === 'function') cb();
            });
        }
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && bd && bd.classList.contains('is-open')) {
                closePmConfirmModal();
            }
        });

        const form = document.getElementById('formSingleRolePermissions');
        if (form) {
            form.addEventListener('submit', function (e) {
                if (pmIsSubmitting) {
                    e.preventDefault();
                    return;
                }

                if (!pmHasUnsavedChanges) {
                    e.preventDefault();
                    if (typeof window.showErpToast === 'function') {
                        window.showErpToast({
                            type: 'info',
                            title: 'Tidak Ada Perubahan',
                            message: 'Belum ada perubahan izin pada peran ini yang perlu disimpan.',
                            duration: 4000,
                        });
                    }
                    return;
                }

                if (!pmConfirmedSubmit) {
                    e.preventDefault();
                    const currentKeys = getCurrentPermsArray();
                    const initialSet = new Set(pmInitialKeys);
                    const currentSet = new Set(currentKeys);
                    const addedKeys = currentKeys.filter(k => !initialSet.has(k));
                    const removedKeys = pmInitialKeys.filter(k => !currentSet.has(k));
                    const isZero = currentKeys.length === 0;

                    openPmConfirmModal({
                        title: isZero ? 'Kosongkan Semua Izin Peran?' : 'Konfirmasi Simpan Izin Peran',
                        subtitle: isZero
                            ? 'Peran ini akan disimpan tanpa satu pun izin operasional aktif.'
                            : 'Tinjau ringkasan perubahan hak akses berikut sebelum diterapkan.',
                        confirmLabel: isZero ? 'Ya, Simpan 0 Izin' : 'Ya, Simpan Izin Peran',
                        isWarning: isZero,
                        showStats: true,
                        addedKeys: addedKeys,
                        removedKeys: removedKeys,
                        totalActive: currentKeys.length,
                        note: isZero
                            ? 'Perhatian: seluruh pengguna dengan peran ini tidak akan dapat melihat maupun mengakses menu operasional apa pun hingga izin diaktifkan kembali.'
                            : 'Perubahan hak akses akan langsung berlaku untuk seluruh pengguna dengan peran ini.',
                        onConfirm: function () {
                            pmConfirmedSubmit = true;
                            form.requestSubmit();
                        }
                    });
                    return;
                }

                pmIsSubmitting = true;
                pmHasUnsavedChanges = false;
                const saveBtn = document.getElementById('btnSaveRolePerms');
                const saveLbl = document.getElementById('btnSaveRolePermsLabel');
                if (saveBtn) {
                    saveBtn.disabled = true;
                    saveBtn.style.opacity = '0.7';
                    saveBtn.style.cursor = 'not-allowed';
                }
                if (saveLbl) saveLbl.textContent = 'Menyimpan...';
            });
        }
    });
</script>

@endsection

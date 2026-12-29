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
            padding: 1.15rem 1.35rem;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.02);
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }
        .pm-active-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 0.75rem;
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
                            <button type="submit" class="btn-pill-dark">
                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                <span>Simpan Izin Peran</span>
                            </button>
                        </div>
                    </div>

                    <div class="brg-filter-form" style="justify-content: space-between;">
                        <div style="display: flex; align-items: center; gap: 0.6rem; flex: 1; flex-wrap: wrap;">
                            <div class="brg-search-wrapper" style="max-width: 340px;">
                                <span class="brg-search-icon">
                                    <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                                    </svg>
                                </span>
                                <input type="text"
                                       id="pmFeatureSearch"
                                       placeholder="Cari nama fitur atau modul..."
                                       class="brg-search-input"
                                       autocomplete="off"
                                       oninput="applyMatrixFilters()">
                            </div>

                            <select id="pmCatSelect" class="brg-select-control" style="min-width: 190px;" onchange="selectMatrixCategory(this.value)">
                                <option value="ALL">Semua Modul ({{ count($modules) }})</option>
                                @foreach ($modules as $groupKey => $group)
                                    @php
                                        $catKey = $group['group_key'] ?? $groupKey;
                                        $shortTitle = match ($catKey) {
                                            'INBOUND'       => 'Pengadaan & Inbound',
                                            'GUDANG'        => 'Gudang Bahan Baku',
                                            'PRODUKSI'      => 'Operasional Produksi',
                                            'STOK_PRODUKSI' => 'Stok WIP & Barang Jadi',
                                            'PENJUALAN'     => 'Penjualan & Outbound',
                                            'KEUANGAN'      => 'Keuangan & Akuntansi',
                                            'SDM'           => 'SDM, Absensi & Payroll',
                                            'MASTER'        => 'Master Data & Sistem',
                                            default         => $stripEmoji($group['group_title'] ?? $catKey),
                                        };
                                    @endphp
                                    <option value="{{ $catKey }}">{{ $shortTitle }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div style="display: inline-flex; align-items: center; gap: 0.35rem; flex-shrink: 0;">
                            <button type="button" id="btnToggleAllGroups" class="btn-pill-outline" style="padding: 0.42rem 0.9rem; font-size: 0.775rem;" onclick="toggleAllGroupsSmart()">
                                Buka Semua
                            </button>
                        </div>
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
                                                                   title="{{ $actions[$stdAct]['label'] }}"
                                                                   {{ $isChecked ? 'checked' : '' }}
                                                                   onchange="onPermissionCheckboxChange()">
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
                                                                           {{ $spChecked ? 'checked' : '' }}
                                                                           onchange="onPermissionCheckboxChange()">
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

<script>
    let pmCurrentCat = 'ALL';
    let pmHasUnsavedChanges = false;
    const pmTotalPerms = {{ $totalAllPerms }};
    const pmExpandedGroups = new Set();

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
        const btn = document.getElementById('btnToggleAllGroups');
        if (!btn) return;
        const cards = Array.from(document.querySelectorAll('#pmGroupsContainer .pm-group-card')).filter(c => c.style.display !== 'none');
        const allOpen = cards.length > 0 && cards.every(c => !c.classList.contains('is-collapsed'));
        btn.textContent = allOpen ? 'Tutup Semua' : 'Buka Semua';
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
        pmHasUnsavedChanges = true;
        const badge = document.getElementById('pmUnsavedBadge');
        if (badge) badge.classList.add('is-visible');
    }

    function onPermissionCheckboxChange() {
        syncGroupStates();
        updatePermCounters();
        markUnsaved();
    }

    function toggleGroupPermissions(groupKey, isChecked) {
        document.querySelectorAll('.pm-perm-cb[data-group="' + groupKey + '"]').forEach(cb => {
            cb.checked = isChecked;
        });
        syncGroupStates();
        updatePermCounters();
        markUnsaved();
    }

    function confirmSwitchRole(e, href) {
        if (!pmHasUnsavedChanges) return true;
        const ok = confirm('Ada perubahan izin yang belum disimpan pada peran ini. Lanjut pindah peran tanpa menyimpan?');
        if (!ok) {
            e.preventDefault();
            return false;
        }
        return true;
    }

    document.addEventListener('DOMContentLoaded', function () {
        syncGroupStates();
        const form = document.getElementById('formSingleRolePermissions');
        if (form) {
            form.addEventListener('submit', function () {
                pmHasUnsavedChanges = false;
            });
        }
    });
</script>

@endsection

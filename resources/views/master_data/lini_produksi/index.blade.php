@extends('layouts.app')

@section('title', 'Master Data Lini Produksi - ERP PT Mirasa')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/gudang/po/po-index.css') }}?v={{ file_exists(public_path('css/gudang/po/po-index.css')) ? filemtime(public_path('css/gudang/po/po-index.css')) : time() }}">
    <link rel="stylesheet" href="{{ asset('css/penjualan/so/so-index.css') }}?v={{ file_exists(public_path('css/penjualan/so/so-index.css')) ? filemtime(public_path('css/penjualan/so/so-index.css')) : time() }}">
    <link rel="stylesheet" href="{{ asset('css/master/lini_produksi/lini-index.css') }}?v={{ filemtime(public_path('css/master/lini_produksi/lini-index.css')) }}">
@endpush

@section('content')
<div class="po-page-wrapper">

    {{-- 1. HEADER HALAMAN STANDAR MONOKROM OBSIDIAN SLATE --}}
    <div class="po-top-header">
        <div>
            <div class="po-header-kicker">Master Data &amp; Produksi</div>
            <h1 class="po-header-title">Master Data Lini Produksi</h1>
            <p class="po-header-subtitle">
                Kelola daftar lini kerja operasional, kategori produk jadi (FG), dan barang dalam proses (WIP).
            </p>
        </div>

        <div class="po-header-actions">
            <a href="{{ route('master.lini_produksi.export_excel', request()->query()) }}"
               class="btn-pill-outline"
               title="Unduh Data Master Lini Produksi (.xlsx) sesuai filter aktif">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
                <span>Export Excel</span>
            </a>

            @if (Auth::user()?->canCreateMasterLiniProduksi())
                <button type="button" onclick="openModal('modalTambahLini')" class="btn-pill-dark">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
                    </svg>
                    <span>Tambah Lini Produksi</span>
                </button>
            @endif
        </div>
    </div>

    {{-- FLASH ALERTS --}}
    @if(session('success'))
        <div style="background: #ecfdf5; border: 1px solid #a7f3d0; border-radius: 10px; padding: 0.85rem 1.15rem; color: #065f46; margin-bottom: 1.25rem; font-size: 0.85rem; font-weight: 600; display: flex; align-items: center; gap: 0.5rem;">
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if(session('error'))
        <div style="background: #fef2f2; border: 1px solid #fecaca; border-radius: 10px; padding: 0.85rem 1.15rem; color: #991b1b; margin-bottom: 1.25rem; font-size: 0.85rem; font-weight: 600; display: flex; align-items: center; gap: 0.5rem;">
            <span>{{ session('error') }}</span>
        </div>
    @endif

    {{-- 2. 4 KARTU KPI STANDAR MONOKROM OBSIDIAN SLATE --}}
    <div class="po-metrics-grid so-metrics-grid-4">
        <div class="po-metric-card">
            <div class="po-metric-top">
                <div class="po-metric-header-left">
                    <span class="po-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                        </svg>
                    </span>
                    <span class="po-metric-label">Total Lini Produksi</span>
                </div>
                <span class="po-metric-dots" aria-hidden="true">&bull;&bull;&bull;</span>
            </div>
            <div class="po-metric-value">{{ number_format($kpiStats['total'] ?? 0, 0, ',', '.') }}</div>
            <div class="po-metric-footer">Seluruh lini kerja terdaftar di master</div>
        </div>

        <div class="po-metric-card">
            <div class="po-metric-top">
                <div class="po-metric-header-left">
                    <span class="po-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </span>
                    <span class="po-metric-label">Lini Aktif</span>
                </div>
                <span class="po-metric-dots" aria-hidden="true">&bull;&bull;&bull;</span>
            </div>
            <div class="po-metric-value">{{ number_format($kpiStats['active'] ?? 0, 0, ',', '.') }}</div>
            <div class="po-metric-footer">
                @if(($kpiStats['inactive'] ?? 0) > 0)
                    <strong>{{ number_format($kpiStats['inactive'], 0, ',', '.') }}</strong> lini nonaktif
                @else
                    Semua lini siap beroperasi
                @endif
            </div>
        </div>

        <div class="po-metric-card">
            <div class="po-metric-top">
                <div class="po-metric-header-left">
                    <span class="po-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                        </svg>
                    </span>
                    <span class="po-metric-label">Work In Progress (WIP)</span>
                </div>
                <span class="po-metric-dots" aria-hidden="true">&bull;&bull;&bull;</span>
            </div>
            <div class="po-metric-value">{{ number_format($kpiStats['wip'] ?? 0, 0, ',', '.') }}</div>
            <div class="po-metric-footer">Lini produksi barang setengah jadi</div>
        </div>

        <div class="po-metric-card">
            <div class="po-metric-top">
                <div class="po-metric-header-left">
                    <span class="po-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                        </svg>
                    </span>
                    <span class="po-metric-label">Finish Good (FG)</span>
                </div>
                <span class="po-metric-dots" aria-hidden="true">&bull;&bull;&bull;</span>
            </div>
            <div class="po-metric-value">{{ number_format($kpiStats['fg'] ?? 0, 0, ',', '.') }}</div>
            <div class="po-metric-footer">Lini pengemasan &amp; produk siap jual</div>
        </div>
    </div>

    {{-- 3. KARTU TABEL UTAMA + PILL TABS + SMART LIVE SEARCH --}}
    @php
        $currentKategori = $kategori ?? null;
        $currentStatus = $status ?? null;
        $baseQuery = array_filter([
            'search' => $search ?? null,
            'status' => $currentStatus,
            'per_page' => ($perPage ?? 15) != 15 ? $perPage : null,
        ]);
    @endphp

    <div class="po-main-card">
        <div class="po-control-bar">
            {{-- Row 1: Pill Tabs Kategori Lini --}}
            <div class="po-tabs-row">
                <div class="po-status-pills">
                    <a href="{{ route('master.lini_produksi.index', $baseQuery) }}"
                       class="po-status-tab {{ empty($currentKategori) ? 'active' : '' }}">
                        <span>Semua Lini</span>
                        <span class="badge-count">{{ $kpiStats['total'] ?? 0 }}</span>
                    </a>
                    <a href="{{ route('master.lini_produksi.index', array_merge($baseQuery, ['kategori' => 'WIP'])) }}"
                       class="po-status-tab {{ $currentKategori === 'WIP' ? 'active' : '' }}">
                        <span>Work In Progress (WIP)</span>
                        <span class="badge-count">{{ $kpiStats['wip'] ?? 0 }}</span>
                    </a>
                    <a href="{{ route('master.lini_produksi.index', array_merge($baseQuery, ['kategori' => 'FG'])) }}"
                       class="po-status-tab {{ $currentKategori === 'FG' ? 'active' : '' }}">
                        <span>Finish Good (FG)</span>
                        <span class="badge-count">{{ $kpiStats['fg'] ?? 0 }}</span>
                    </a>
                </div>

                <span style="color: #64748b; font-size: 0.8125rem; white-space: nowrap;">
                    Total: <strong style="color: #0f172a;">{{ number_format($liniList->total(), 0, ',', '.') }}</strong> lini
                </span>
            </div>

            {{-- Row 2: Smart Live Search + Status Filter + Reset --}}
            <form action="{{ route('master.lini_produksi.index') }}" method="GET" id="liniFilterForm" class="po-filter-form">
                @if(!empty($currentKategori))
                    <input type="hidden" name="kategori" value="{{ $currentKategori }}">
                @endif
                @if(($perPage ?? 15) != 15)
                    <input type="hidden" name="per_page" value="{{ $perPage }}">
                @endif

                <div class="po-search-wrapper">
                    <span class="po-search-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                    </span>
                    <input type="text"
                           id="liniSmartSearchInput"
                           name="search"
                           value="{{ $search ?? '' }}"
                           placeholder="Cari kode atau nama lini produksi..."
                           autocomplete="off"
                           class="po-search-input">
                </div>

                <select name="status" class="po-select-control" onchange="this.form.submit()" aria-label="Filter Status Lini">
                    <option value="">Semua Status</option>
                    <option value="active" {{ $currentStatus === 'active' ? 'selected' : '' }}>Aktif</option>
                    <option value="inactive" {{ $currentStatus === 'inactive' ? 'selected' : '' }}>Nonaktif</option>
                </select>

                <x-btn-reset :href="route('master.lini_produksi.index', ($perPage ?? 15) != 15 ? ['per_page' => $perPage] : [])" title="Reset Semua Filter" auto-hide />
            </form>
        </div>

        <div style="overflow-x: auto;">
            <table style="width: 100%; border-collapse: collapse;">
                <thead>
                    <tr>
                        <th style="width: 50px; text-align: center;">No</th>
                        <th style="width: 130px; text-align: left;">Kode Lini</th>
                        <th style="text-align: left;">Nama Lini / Tujuan</th>
                        <th style="width: 190px; text-align: left;">Kategori</th>
                        <th style="width: 175px; text-align: left;">Format Batch</th>
                        <th style="text-align: left;">Keterangan</th>
                        <th style="width: 145px; text-align: center;">Status</th>
                        <th style="width: 100px; text-align: center; white-space: nowrap;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($liniList as $index => $item)
                        <tr>
                            <td style="text-align: center; color: #64748b; font-size: 0.85rem;">
                                {{ $liniList->firstItem() + $index }}
                            </td>
                            <td>
                                <strong style="color: #0f172a; font-family: monospace; font-size: 0.85rem;">{{ $item->lini_cd }}</strong>
                            </td>
                            <td style="font-weight: 600; color: #0f172a;">
                                {{ $item->lini_nm }}
                            </td>
                            <td>
                                @if(str_contains(strtoupper((string) $item->kategori_lini), 'WIP'))
                                    <span class="badge-category-wip">
                                        Work In Progress (WIP)
                                    </span>
                                @elseif(str_contains(strtoupper((string) $item->kategori_lini), 'FG') || str_contains(strtoupper((string) $item->kategori_lini), 'FINISH'))
                                    <span class="badge-category-fg">
                                        Finish Good (FG)
                                    </span>
                                @else
                                    <span class="badge-category-default">
                                        {{ $item->kategori_lini }}
                                    </span>
                                @endif
                            </td>
                            <td>
                                @if ($item->tipe_batch === 'IFM')
                                    <span style="color: #0369a1; font-weight: 600; font-size: 0.825rem;">
                                        Shift &amp; Karton (IFM)
                                    </span>
                                @else
                                    <span style="color: #64748b; font-size: 0.825rem;">
                                        Standar Tanggal
                                    </span>
                                @endif
                            </td>
                            <td style="color: #64748b; font-size: 0.825rem;">
                                {{ $item->keterangan ?: '-' }}
                            </td>
                            <td style="text-align: center; vertical-align: middle;">
                                <div class="lini-status-cell"
                                     id="statusWrapper-{{ $item->lini_id }}"
                                     title="{{ $item->active_st ? 'Klik untuk menonaktifkan status' : 'Klik untuk mengaktifkan status' }}">
                                    <label class="clean-switch {{ !Auth::user()?->canEditMasterLiniProduksi() ? 'is-disabled' : '' }}">
                                        <input type="checkbox"
                                               id="toggleLini-{{ $item->lini_id }}"
                                               class="clean-switch-input"
                                               data-id="{{ $item->lini_id }}"
                                               data-name="{{ $item->lini_cd }}"
                                               data-url="{{ route('master.lini_produksi.toggle_status', $item->lini_id) }}"
                                               {{ $item->active_st ? 'checked' : '' }}
                                               {{ !Auth::user()?->canEditMasterLiniProduksi() ? 'disabled' : '' }}
                                               onchange="handleToggleLiniStatus(this, '{{ $item->lini_id }}')">
                                        <span class="clean-switch-track">
                                            <span class="clean-switch-thumb"></span>
                                        </span>
                                    </label>
                                    <span id="statusBadge-{{ $item->lini_id }}"
                                          class="lini-status-badge {{ $item->active_st ? 'status-active' : 'status-inactive' }}"
                                          onclick="document.getElementById('toggleLini-{{ $item->lini_id }}')?.click()">
                                        <span class="status-dot"></span>
                                        <span class="status-text">{{ $item->active_st ? 'Aktif' : 'Nonaktif' }}</span>
                                    </span>
                                </div>
                            </td>
                            <td style="text-align: center; vertical-align: middle; white-space: nowrap;">
                                @if (Auth::user()?->canEditMasterLiniProduksi() || Auth::user()?->canDeleteMasterLiniProduksi())
                                    <button type="button"
                                        class="btn-action-trigger"
                                        onclick="toggleSmartActionDropdown(this, event, 'action-menu-{{ $item->lini_id }}')">
                                        <span>Aksi</span>
                                        <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                    </button>

                                    <div id="action-menu-{{ $item->lini_id }}" class="action-dropdown-menu">
                                        @if (Auth::user()?->canEditMasterLiniProduksi())
                                            <a href="{{ route('master.lini_produksi.edit', $item->lini_id) }}" class="action-dropdown-item">
                                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                                <span>Edit Data Lini</span>
                                            </a>
                                        @endif

                                        @if (Auth::user()?->canDeleteMasterLiniProduksi())
                                            <div class="action-dropdown-divider"></div>
                                            <button type="button"
                                                 class="action-dropdown-item danger-item"
                                                 onclick="confirmDeleteLini('{{ route('master.lini_produksi.destroy', $item->lini_id) }}', '{{ addslashes($item->lini_cd) }}', '{{ addslashes($item->lini_nm) }}')">
                                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                                <span>Nonaktifkan</span>
                                            </button>
                                        @endif
                                    </div>
                                @else
                                    <span style="color: #94a3b8; font-size: 0.8rem;">-</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" style="text-align: center; padding: 3rem 1rem; color: #94a3b8;">
                                Belum ada data lini produksi yang sesuai filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Pagination Standar ERP --}}
        @include('penjualan.partials.pagination-modern', [
            'paginator' => $liniList,
            'unit' => 'lini',
        ])
    </div>

</div>

{{-- MODALS --}}
@include('master_data.lini_produksi.partials.modal-create')
@include('master_data.lini_produksi.partials.modal-delete')

@endsection

@push('scripts')
    <script src="{{ asset('js/master/lini_produksi/lini-index.js') }}?v={{ filemtime(public_path('js/master/lini_produksi/lini-index.js')) }}"></script>
@endpush

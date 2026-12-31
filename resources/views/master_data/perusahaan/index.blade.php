@extends('layouts.app')

@section('title', 'Master Perusahaan & Entitas Bisnis - ERP PT Mirasa')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/gudang/po/po-index.css') }}?v={{ file_exists(public_path('css/gudang/po/po-index.css')) ? filemtime(public_path('css/gudang/po/po-index.css')) : time() }}">
    <link rel="stylesheet" href="{{ asset('css/penjualan/so/so-index.css') }}?v={{ file_exists(public_path('css/penjualan/so/so-index.css')) ? filemtime(public_path('css/penjualan/so/so-index.css')) : time() }}">
    <link rel="stylesheet" href="{{ asset('css/master/perusahaan/perusahaan-index.css') }}?v={{ file_exists(public_path('css/master/perusahaan/perusahaan-index.css')) ? filemtime(public_path('css/master/perusahaan/perusahaan-index.css')) : time() }}">
@endpush

@section('content')
<div class="po-page-wrapper">

    {{-- 1. HEADER HALAMAN STANDAR MONOKROM OBSIDIAN SLATE --}}
    <div class="po-top-header">
        <div>
            <div class="po-header-kicker">Master Data &amp; Entitas</div>
            <h1 class="po-header-title">Master Perusahaan &amp; Entitas Bisnis</h1>
            <p class="po-header-subtitle">
                Kelola kantor pusat, pabrik, cabang, dan anak perusahaan (PT Mirasa Food Industry, CV Bahtera Mandiri Bersama, dll).
            </p>
        </div>

        <div class="po-header-actions">
            <a href="{{ route('master.perusahaan.export_excel', request()->query()) }}"
               class="btn-pill-outline"
               title="Unduh Data Master Perusahaan (.xlsx) sesuai filter aktif">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
                <span>Export Excel</span>
            </a>

            @if (Auth::user()?->canCreateMasterPerusahaan())
                <button type="button" onclick="openModal('modalTambahPerusahaan')" class="btn-pill-dark">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
                    </svg>
                    <span>Tambah Perusahaan</span>
                </button>
            @endif
        </div>
    </div>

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
                    <span class="po-metric-label">Total Entitas Bisnis</span>
                </div>
                <span class="po-metric-dots" aria-hidden="true">&bull;&bull;&bull;</span>
            </div>
            <div class="po-metric-value">{{ number_format($kpiStats['total'] ?? 0, 0, ',', '.') }}</div>
            <div class="po-metric-footer">Seluruh perusahaan aktif terdaftar</div>
        </div>

        <div class="po-metric-card">
            <div class="po-metric-top">
                <div class="po-metric-header-left">
                    <span class="po-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
                        </svg>
                    </span>
                    <span class="po-metric-label">Kantor Pusat</span>
                </div>
                <span class="po-metric-dots" aria-hidden="true">&bull;&bull;&bull;</span>
            </div>
            <div class="po-metric-value">{{ number_format($kpiStats['pusat'] ?? 0, 0, ',', '.') }}</div>
            <div class="po-metric-footer">Entitas kantor pusat &amp; pabrik utama</div>
        </div>

        <div class="po-metric-card">
            <div class="po-metric-top">
                <div class="po-metric-header-left">
                    <span class="po-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                        </svg>
                    </span>
                    <span class="po-metric-label">Cabang</span>
                </div>
                <span class="po-metric-dots" aria-hidden="true">&bull;&bull;&bull;</span>
            </div>
            <div class="po-metric-value">{{ number_format($kpiStats['cabang'] ?? 0, 0, ',', '.') }}</div>
            <div class="po-metric-footer">Kantor &amp; unit operasional cabang</div>
        </div>

        <div class="po-metric-card">
            <div class="po-metric-top">
                <div class="po-metric-header-left">
                    <span class="po-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 14v3m4-3v3m4-3v3M3 21h18M3 10h18M3 7l9-4 9 4M4 10h16v11H4V10z"/>
                        </svg>
                    </span>
                    <span class="po-metric-label">Anak Perusahaan</span>
                </div>
                <span class="po-metric-dots" aria-hidden="true">&bull;&bull;&bull;</span>
            </div>
            <div class="po-metric-value">{{ number_format($kpiStats['anak'] ?? 0, 0, ',', '.') }}</div>
            <div class="po-metric-footer">Entitas afiliasi &amp; anak perusahaan</div>
        </div>
    </div>

    {{-- 3. KARTU TABEL UTAMA + PILL TABS + SMART LIVE SEARCH --}}
    @php
        $currentTipe = $tipe ?? null;
        $baseQuery = array_filter([
            'search' => $search ?? null,
            'per_page' => ($perPage ?? 15) != 15 ? $perPage : null,
        ]);
    @endphp

    <div class="po-main-card">
        <div class="po-control-bar">
            {{-- Row 1: Pill Tabs Tipe Entitas --}}
            <div class="po-tabs-row">
                <div class="po-status-pills">
                    <a href="{{ route('master.perusahaan.index', $baseQuery) }}"
                       class="po-status-tab {{ empty($currentTipe) ? 'active' : '' }}">
                        <span>Semua Entitas</span>
                        <span class="badge-count">{{ $kpiStats['total'] ?? 0 }}</span>
                    </a>
                    <a href="{{ route('master.perusahaan.index', array_merge($baseQuery, ['tipe' => 'Pusat'])) }}"
                       class="po-status-tab {{ strcasecmp((string) $currentTipe, 'Pusat') === 0 ? 'active' : '' }}">
                        <span>Pusat</span>
                        <span class="badge-count">{{ $kpiStats['pusat'] ?? 0 }}</span>
                    </a>
                    <a href="{{ route('master.perusahaan.index', array_merge($baseQuery, ['tipe' => 'Cabang'])) }}"
                       class="po-status-tab {{ strcasecmp((string) $currentTipe, 'Cabang') === 0 ? 'active' : '' }}">
                        <span>Cabang</span>
                        <span class="badge-count">{{ $kpiStats['cabang'] ?? 0 }}</span>
                    </a>
                    <a href="{{ route('master.perusahaan.index', array_merge($baseQuery, ['tipe' => 'Anak Perusahaan'])) }}"
                       class="po-status-tab {{ strcasecmp((string) $currentTipe, 'Anak Perusahaan') === 0 ? 'active' : '' }}">
                        <span>Anak Perusahaan</span>
                        <span class="badge-count">{{ $kpiStats['anak'] ?? 0 }}</span>
                    </a>
                </div>

                <span style="color: #64748b; font-size: 0.8125rem; white-space: nowrap;">
                    Total: <strong style="color: #0f172a;">{{ number_format($gudangs->total(), 0, ',', '.') }}</strong> entitas
                </span>
            </div>

            {{-- Row 2: Smart Live Search + Reset --}}
            <form action="{{ route('master.perusahaan.index') }}" method="GET" id="perusahaanFilterForm" class="po-filter-form">
                @if(!empty($currentTipe))
                    <input type="hidden" name="tipe" value="{{ $currentTipe }}">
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
                           id="perusahaanSmartSearchInput"
                           name="search"
                           value="{{ $search ?? '' }}"
                           placeholder="Cari kode, nama perusahaan, atau alamat..."
                           autocomplete="off"
                           class="po-search-input">
                </div>

                <x-btn-reset :href="route('master.perusahaan.index', ($perPage ?? 15) != 15 ? ['per_page' => $perPage] : [])" title="Reset Semua Filter" auto-hide />
            </form>
        </div>

        <div style="overflow-x: auto;">
            <table style="width: 100%; border-collapse: collapse;">
                <thead>
                    <tr>
                        <th style="width: 50px; text-align: center;">No</th>
                        <th style="text-align: left;">Nama Perusahaan / Entitas</th>
                        <th style="width: 120px; text-align: left;">Kode</th>
                        <th style="width: 110px; text-align: left;">Entitas</th>
                        <th style="width: 170px; text-align: left;">Tipe Entitas</th>
                        <th style="text-align: left;">Alamat &amp; Kontak</th>
                        <th style="width: 100px; text-align: center; white-space: nowrap;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($gudangs as $index => $item)
                        <tr>
                            <td style="text-align: center; color: #64748b; font-size: 0.85rem;">
                                {{ $gudangs->firstItem() + $index }}
                            </td>
                            <td>
                                <strong style="color: #0f172a; font-size: 0.9rem;">{{ $item->gudang_nm }}</strong>
                            </td>
                            <td>
                                <span style="display: inline-block; background: #f1f5f9; color: #334155; border: 1px solid #e2e8f0; font-family: monospace; font-weight: 700; font-size: 0.78rem; padding: 0.2rem 0.55rem; border-radius: 6px;">
                                    {{ $item->gudang_cd }}
                                </span>
                            </td>
                            <td>
                                @php
                                    $entityCode = strtoupper(trim((string) ($item->entity_cd ?: \App\Models\MasterData\MstGudang::resolveEntityFilterCode($item))));
                                @endphp
                                <span class="entity-code-badge">{{ $entityCode }}</span>
                            </td>
                            <td>
                                @php
                                    $badgeBg = '#f1f5f9';
                                    $badgeClr = '#334155';
                                    $badgeBorder = '#e2e8f0';
                                    if (strcasecmp((string) $item->tipe_gudang_cd, 'Cabang') === 0) {
                                        $badgeBg = '#fef3c7'; $badgeClr = '#b45309'; $badgeBorder = '#fde68a';
                                    } elseif (strcasecmp((string) $item->tipe_gudang_cd, 'Pusat') === 0 || empty($item->tipe_gudang_cd)) {
                                        $badgeBg = '#e0f2fe'; $badgeClr = '#0369a1'; $badgeBorder = '#bae6fd';
                                    } elseif (strcasecmp((string) $item->tipe_gudang_cd, 'Anak Perusahaan') === 0) {
                                        $badgeBg = '#f3e8ff'; $badgeClr = '#7e22ce'; $badgeBorder = '#e9d5ff';
                                    }
                                @endphp
                                <span style="display: inline-flex; align-items: center; background: {{ $badgeBg }}; color: {{ $badgeClr }}; border: 1px solid {{ $badgeBorder }}; font-size: 0.74rem; font-weight: 700; padding: 0.22rem 0.65rem; border-radius: 9999px; white-space: nowrap;">
                                    {{ $item->tipe_gudang_cd ?: 'Pusat' }}
                                </span>
                            </td>
                            <td>
                                <div style="font-size: 0.8125rem; color: #475569; display: flex; flex-direction: column; gap: 0.22rem;">
                                    <div style="display: flex; align-items: flex-start; gap: 0.4rem;">
                                        <svg width="13" height="13" fill="none" stroke="#64748b" viewBox="0 0 24 24" style="flex-shrink: 0; margin-top: 2px;" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                                        </svg>
                                        <span>{{ $item->alamat_txt ?: '-' }}</span>
                                    </div>
                                    @if (!empty($item->telepon))
                                        <div style="display: flex; align-items: center; gap: 0.4rem; color: #059669; font-weight: 600;">
                                            <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="flex-shrink: 0;" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/>
                                            </svg>
                                            <span>{{ $item->telepon }}</span>
                                        </div>
                                    @endif
                                </div>
                            </td>
                            <td style="text-align: center; vertical-align: middle; white-space: nowrap;">
                                @if (Auth::user()?->canEditMasterPerusahaan() || Auth::user()?->canDeleteMasterPerusahaan())
                                    <button type="button"
                                        class="btn-action-trigger"
                                        onclick="toggleSmartActionDropdown(this, event, 'action-menu-{{ $item->gudang_id }}')">
                                        <span>Aksi</span>
                                        <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                    </button>

                                    <div id="action-menu-{{ $item->gudang_id }}" class="action-dropdown-menu">
                                        @if (Auth::user()?->canEditMasterPerusahaan())
                                            <button type="button"
                                                class="action-dropdown-item"
                                                onclick="closeAllActionDropdowns(); editPerusahaan({{ $item->gudang_id }}, '{{ addslashes($item->gudang_cd) }}', '{{ addslashes($item->gudang_nm) }}', '{{ addslashes($item->tipe_gudang_cd ?? '') }}', '{{ addslashes($item->alamat_txt ?? '') }}', '{{ addslashes($item->telepon ?? '') }}', '{{ addslashes($item->entity_cd ?? \App\Models\MasterData\MstGudang::resolveEntityFilterCode($item)) }}')">
                                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                                <span>Edit Perusahaan</span>
                                            </button>
                                        @endif

                                        @if (Auth::user()?->canEditMasterPerusahaan() && Auth::user()?->canDeleteMasterPerusahaan())
                                            <div class="action-dropdown-divider"></div>
                                        @endif

                                        @if (Auth::user()?->canDeleteMasterPerusahaan())
                                            <button type="button"
                                                class="action-dropdown-item danger-item"
                                                onclick="closeAllActionDropdowns(); openDeletePerusahaanModal({{ $item->gudang_id }}, '{{ addslashes($item->gudang_cd) }}', '{{ addslashes($item->gudang_nm) }}')">
                                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                                <span>Hapus / Nonaktifkan</span>
                                            </button>
                                        @endif
                                    </div>
                                @else
                                    <span style="font-size: 0.75rem; color: #94a3b8;">-</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" style="text-align: center; padding: 3rem 1rem; color: #94a3b8;">
                                Belum ada data perusahaan yang sesuai filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Pagination Standar ERP --}}
        @include('penjualan.partials.pagination-modern', [
            'paginator' => $gudangs,
            'unit' => 'entitas',
        ])
    </div>

</div>

{{-- MODALS --}}
@include('master_data.perusahaan.partials.modal-create')
@include('master_data.perusahaan.partials.modal-edit')
@include('master_data.perusahaan.partials.modal-delete')

@push('scripts')
<script>
    window.masterPerusahaanConfig = {
        baseUrl: "{{ url('master-perusahaan') }}",
        csrfToken: "{{ csrf_token() }}"
    };
</script>
<script src="{{ asset('js/master/perusahaan/perusahaan-index.js') }}?v={{ file_exists(public_path('js/master/perusahaan/perusahaan-index.js')) ? filemtime(public_path('js/master/perusahaan/perusahaan-index.js')) : time() }}"></script>
@endpush
@endsection

@extends('layouts.app')

@section('title', 'Penyesuaian Stok (Stock Adjustment) - ERP PT Mirasa')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/gudang/adjustment/adjustment-index.css') }}?v={{ file_exists(public_path('css/gudang/adjustment/adjustment-index.css')) ? filemtime(public_path('css/gudang/adjustment/adjustment-index.css')) : time() }}">
@endpush

@section('content')
<div class="adj-page-wrapper">

    {{-- 1. TOP HEADER --}}
    <div class="adj-top-header">
        <div>
            <div class="adj-header-kicker">Gudang Bahan &amp; Material</div>
            <h1 class="adj-header-title">Penyesuaian Stok (Stock Adjustment)</h1>
            <p class="adj-header-subtitle">
                Kelola berita acara hasil stock opname fisik dan koreksi saldo kartu stok gudang.
            </p>
        </div>
        <div class="adj-header-actions">
            <a href="{{ route('gudang.stok.rekap') }}" class="btn-pill-outline" title="Buka Rekapitulasi Saldo Stok Komoditas">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
                <span>Rekap Stok</span>
            </a>
            @if(auth()->user()?->canCreateAdjustment())
                <a href="{{ route('gudang.adjustment.create') }}" class="btn-pill-dark">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
                    </svg>
                    <span>Catat Stok Opname</span>
                </a>
            @endif
        </div>
    </div>

    {{-- FLASH MESSAGES --}}
    @if(session('success'))
        <div class="adj-alert adj-alert-success">
            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
            </svg>
            <span>{{ session('success') }}</span>
        </div>
    @endif
    @if(session('error'))
        <div class="adj-alert adj-alert-error">
            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    {{-- 2. 4 KPI CARDS --}}
    <div class="adj-metrics-grid">
        <div class="adj-metric-card">
            <div class="adj-metric-top">
                <div class="adj-metric-header-left">
                    <span class="adj-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                        </svg>
                    </span>
                    <span class="adj-metric-label">Total Dokumen</span>
                </div>
                <span class="adj-metric-dots">&bull;&bull;&bull;</span>
            </div>
            <div class="adj-metric-value">{{ number_format($metrics['total_dokumen']) }}</div>
            <div class="adj-metric-footer">{{ number_format($metrics['total_item']) }} baris komoditas disesuaikan</div>
        </div>

        @if($canViewNilai ?? false)
            <div class="adj-metric-card">
                <div class="adj-metric-top">
                    <div class="adj-metric-header-left">
                        <span class="adj-metric-icon">
                            <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 17h8m0 0V9m0 8l-8-8-4 4-6-6"/>
                            </svg>
                        </span>
                        <span class="adj-metric-label">Nilai Defisit (Susut)</span>
                    </div>
                    <span class="adj-metric-dots">&bull;&bull;&bull;</span>
                </div>
                <div class="adj-metric-value is-deficit">-Rp {{ number_format($metrics['total_defisit_nilai'], 0, ',', '.') }}</div>
                <div class="adj-metric-footer">Penyusutan alami, rusak &amp; selisih kurang</div>
            </div>

            <div class="adj-metric-card">
                <div class="adj-metric-top">
                    <div class="adj-metric-header-left">
                        <span class="adj-metric-icon">
                            <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/>
                            </svg>
                        </span>
                        <span class="adj-metric-label">Nilai Surplus (Lebih)</span>
                    </div>
                    <span class="adj-metric-dots">&bull;&bull;&bull;</span>
                </div>
                <div class="adj-metric-value is-surplus">+Rp {{ number_format($metrics['total_surplus_nilai'], 0, ',', '.') }}</div>
                <div class="adj-metric-footer">Kelebihan fisik &amp; temuan opname</div>
            </div>

            <div class="adj-metric-card">
                <div class="adj-metric-top">
                    <div class="adj-metric-header-left">
                        <span class="adj-metric-icon">
                            <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 6l3 1m0 0l-3 9a5.002 5.002 0 006.001 0M6 7l3 9M6 7l6-2m6 2l3-1m-3 1l-3 9a5.002 5.002 0 006.001 0M18 7l3 9m-3-9l-6-2m0-2v2m0 16V5m0 16H9m3 0h3"/>
                            </svg>
                        </span>
                        <span class="adj-metric-label">Net Dampak Persediaan</span>
                    </div>
                    <span class="adj-metric-dots">&bull;&bull;&bull;</span>
                </div>
                <div class="adj-metric-value {{ $metrics['net_selisih_nilai'] < 0 ? 'is-deficit' : ($metrics['net_selisih_nilai'] > 0 ? 'is-surplus' : '') }}">
                    {{ $metrics['net_selisih_nilai'] < 0 ? '-' : ($metrics['net_selisih_nilai'] > 0 ? '+' : '') }}Rp {{ number_format(abs($metrics['net_selisih_nilai']), 0, ',', '.') }}
                </div>
                <div class="adj-metric-footer">Dampak nilai buku persediaan bersih</div>
            </div>
        @endif
    </div>

    {{-- 3. MAIN DATA CARD --}}
    <div class="adj-main-card">
        <div class="adj-control-bar">
            <div class="adj-tabs-row">
                <div class="po-status-pills">
                    <a href="{{ route('gudang.adjustment.index', array_merge(request()->except('page'), ['view' => 'item'])) }}"
                       data-adj-view="item"
                       class="po-status-tab {{ $viewType === 'item' ? 'active' : '' }}">
                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M3 14h18m-9-4v8m-7 4h14a2 2 0 002-2V6a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                        </svg>
                        <span>Per Item</span>
                    </a>
                    <a href="{{ route('gudang.adjustment.index', array_merge(request()->except('page'), ['view' => 'header'])) }}"
                       data-adj-view="header"
                       class="po-status-tab {{ $viewType === 'header' ? 'active' : '' }}">
                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                        </svg>
                        <span>Per Dokumen</span>
                    </a>
                </div>

                <div class="adj-view-controls">
                    <span id="adjLiveLoadingText" class="adj-live-loading is-hidden" role="status" aria-live="polite">
                        Memuat data...
                    </span>
                    <div class="adj-total-meta">
                        <span>Total:</span>
                        <strong id="adjTotalBadgeCount">{{ number_format($dataList->total(), 0, ',', '.') }}</strong>
                        <span id="adjTotalUnitLabel">{{ $viewType === 'item' ? 'baris rincian' : 'dokumen' }}</span>
                    </div>
                </div>
            </div>

            <form id="formAdjFilter" action="{{ route('gudang.adjustment.index') }}" method="GET" class="adj-filter-form">
                <input type="hidden" id="adjFilterView" name="view" value="{{ $viewType }}">

                <div class="adj-search-wrapper">
                    <span class="adj-search-icon" aria-hidden="true">
                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                    </span>
                    <input type="text"
                           id="adjSearchInput"
                           name="search"
                           value="{{ $filters['search'] ?? '' }}"
                           placeholder="Cari nama barang, kode barang, atau no. dokumen..."
                           autocomplete="off"
                           class="adj-filter-input adj-search-input">
                </div>

                <select id="adjFilterGudang" name="gudang_id" class="adj-filter-select adj-filter-gudang" aria-label="Filter Gudang">
                    <option value="">Semua Gudang</option>
                    @foreach ($gudangList as $gdg)
                        <option value="{{ $gdg->gudang_id }}" {{ (($filters['gudang_id'] ?? '') == $gdg->gudang_id) ? 'selected' : '' }}>
                            {{ $gdg->display_name ?? $gdg->gudang_nm }}
                        </option>
                    @endforeach
                </select>

                <select id="adjFilterSelisih" name="tipe_selisih" class="adj-filter-select adj-filter-selisih" aria-label="Filter Tipe Selisih">
                    <option value="">Semua Selisih</option>
                    <option value="DEFISIT" {{ (($filters['tipe_selisih'] ?? '') === 'DEFISIT') ? 'selected' : '' }}>Defisit / Susut</option>
                    <option value="SURPLUS" {{ (($filters['tipe_selisih'] ?? '') === 'SURPLUS') ? 'selected' : '' }}>Surplus / Lebih</option>
                    <option value="MATCH" {{ (($filters['tipe_selisih'] ?? '') === 'MATCH') ? 'selected' : '' }}>Cocok / Imbang</option>
                </select>

                <input type="date"
                       id="adjFilterDate"
                       name="adj_tgl"
                       value="{{ $filters['adj_tgl'] ?? '' }}"
                       class="adj-filter-input adj-filter-date"
                       title="Filter Tanggal Penyesuaian"
                       aria-label="Filter Tanggal Penyesuaian">

                <a href="{{ route('gudang.adjustment.index', ['view' => $viewType]) }}"
                   id="adjResetFilterBtn"
                   data-adj-reset="true"
                   class="adj-btn-reset {{ !empty($hasActiveFilter) ? '' : 'is-hidden' }}"
                   title="Hapus Semua Filter">
                    Reset
                </a>
            </form>
        </div>

        <div id="adjLiveFilterError" class="adj-live-error is-hidden" role="alert">
            <span id="adjLiveFilterErrorText">Gagal memuat daftar Penyesuaian Stok. Periksa koneksi jaringan lalu coba lagi.</span>
            <button type="button" id="adjLiveFilterRetry" class="btn-adj-retry">Coba Lagi</button>
        </div>

        <div id="adjTableWrapper" class="adj-table-region">
            @include('gudang.adjustment.partials.table-content')
        </div>
    </div>
</div>

@include('gudang.adjustment.partials.modal-void')
@include('gudang.adjustment.partials.modal-approve')
@endsection

@push('scripts')
    <script>
        window.adjIndexConfig = {
            voidUrlTemplate: "{{ route('gudang.adjustment.void', ['id' => '__ID__']) }}",
            approveUrlTemplate: "{{ route('gudang.adjustment.approve', ['id' => '__ID__']) }}"
        };
    </script>
    <script src="{{ asset('js/gudang/adjustment/adjustment-index.js') }}?v={{ file_exists(public_path('js/gudang/adjustment/adjustment-index.js')) ? filemtime(public_path('js/gudang/adjustment/adjustment-index.js')) : time() }}"></script>
@endpush

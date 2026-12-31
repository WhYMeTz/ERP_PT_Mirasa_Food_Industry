@extends('layouts.app')

@section('title', 'Master Data Supplier - ERP PT Mirasa')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/master/supplier/supplier-index.css') }}?v={{ file_exists(public_path('css/master/supplier/supplier-index.css')) ? filemtime(public_path('css/master/supplier/supplier-index.css')) : time() }}">
@endpush

@section('content')
@php
    $currentStatus = $filters['status'] ?? 'aktif';
    $hasActiveFilter = !empty($search)
        || !empty($filters['jenis'])
        || !empty($filters['kota'])
        || (isset($filters['top']) && $filters['top'] !== '' && $filters['top'] !== null)
        || ($currentStatus !== 'aktif');
@endphp

<div class="sup-page-wrapper">
    {{-- 1. TOP HEADER SECTION --}}
    <div class="sup-top-header">
        <div>
            <div class="sup-header-kicker">MASTER DATA &bull; PENGADAAN</div>
            <h1 class="sup-header-title">Master Data Supplier</h1>
            <p class="sup-header-subtitle">
                Kelola direktori mitra pemasok bahan baku, bahan penolong, kemasan, dan termin pembayaran.
            </p>
        </div>

        <div class="sup-header-actions">
            <a href="{{ url('master-supplier/export') }}" class="btn-pill-outline">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                </svg>
                <span>Export Excel</span>
            </a>

            @if (Auth::user()?->canCreateMasterSupplier())
                <button type="button" class="btn-pill-outline" onclick="openImportSupplierModal()">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/>
                    </svg>
                    <span>Import Excel</span>
                </button>

                <button type="button" class="btn-pill-dark" onclick="openCreateSupplierModal()">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
                    </svg>
                    <span>Tambah Supplier</span>
                </button>
            @endif
        </div>
    </div>

    {{-- 2. METRICS CARDS (4 KOLOM) --}}
    <div class="sup-metrics-grid">
        <div class="sup-metric-card">
            <div class="sup-metric-top">
                <div class="sup-metric-header-left">
                    <span class="sup-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                        </svg>
                    </span>
                    <span class="sup-metric-label">Total Supplier Aktif</span>
                </div>
                <span class="sup-metric-dots">&bull;&bull;&bull;</span>
            </div>
            <div class="sup-metric-value" data-sup-metric="total_aktif">{{ number_format($metrics['total_aktif'] ?? 0) }}</div>
            <div class="sup-metric-footer">Mitra terdaftar siap transaksi</div>
        </div>

        <div class="sup-metric-card">
            <div class="sup-metric-top">
                <div class="sup-metric-header-left">
                    <span class="sup-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                        </svg>
                    </span>
                    <span class="sup-metric-label">Bahan Baku / Petani</span>
                </div>
                <span class="sup-metric-dots">&bull;&bull;&bull;</span>
            </div>
            <div class="sup-metric-value" data-sup-metric="bahan_baku">{{ number_format($metrics['bahan_baku'] ?? 0) }}</div>
            <div class="sup-metric-footer">Pemasok komoditas utama</div>
        </div>

        <div class="sup-metric-card">
            <div class="sup-metric-top">
                <div class="sup-metric-header-left">
                    <span class="sup-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                        </svg>
                    </span>
                    <span class="sup-metric-label">Pendukung &amp; Jasa</span>
                </div>
                <span class="sup-metric-dots">&bull;&bull;&bull;</span>
            </div>
            <div class="sup-metric-value" data-sup-metric="pendukung_jasa">{{ number_format($metrics['pendukung_jasa'] ?? 0) }}</div>
            <div class="sup-metric-footer">Kemasan, bumbu, &amp; vendor lain</div>
        </div>

        <div class="sup-metric-card">
            <div class="sup-metric-top">
                <div class="sup-metric-header-left">
                    <span class="sup-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </span>
                    <span class="sup-metric-label">Rata-rata TOP</span>
                </div>
                <span class="sup-metric-dots">&bull;&bull;&bull;</span>
            </div>
            <div class="sup-metric-value" data-sup-metric="avg_top">{{ number_format($metrics['avg_top'] ?? 0, 1) }} hari</div>
            <div class="sup-metric-footer">Estimasi tempo pembayaran</div>
        </div>
    </div>

    {{-- 3. MAIN DATA CARD --}}
    <div class="sup-main-card">
        <div class="sup-control-bar">
            <div class="sup-tabs-row">
                <div class="sup-status-pills">
                    <a href="{{ route('master.supplier.index', ['status' => 'aktif']) }}"
                       data-status-value="aktif"
                       class="sup-status-tab {{ $currentStatus === 'aktif' ? 'active' : '' }}">
                        <span>Aktif</span>
                    </a>
                    <a href="{{ route('master.supplier.index', ['status' => 'nonaktif']) }}"
                       data-status-value="nonaktif"
                       class="sup-status-tab {{ $currentStatus === 'nonaktif' ? 'active' : '' }}">
                        <span>Nonaktif</span>
                    </a>
                    <a href="{{ route('master.supplier.index', ['status' => 'semua']) }}"
                       data-status-value="semua"
                       class="sup-status-tab {{ $currentStatus === 'semua' ? 'active' : '' }}">
                        <span>Semua Status</span>
                    </a>
                </div>

                <div class="sup-view-controls">
                    <span id="supLiveLoadingText" class="sup-live-loading is-hidden" role="status" aria-live="polite">
                        Memuat data...
                    </span>
                    <div class="sup-total-badge">
                        Total: <strong id="supTotalBadgeCount">{{ number_format($suppliers->total(), 0, ',', '.') }}</strong> supplier
                    </div>
                </div>
            </div>

            <form id="formSupplierFilter" action="{{ route('master.supplier.index') }}" method="GET" class="sup-filter-form">
                <input type="hidden" id="supFilterPerPage" name="per_page" value="{{ $perPage }}">

                <div class="sup-search-wrapper">
                    <span class="sup-search-icon" aria-hidden="true">
                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                    </span>
                    <input type="text"
                           id="supSearchInput"
                           name="search"
                           value="{{ $search ?? '' }}"
                           placeholder="Cari Kode, Nama Supplier, PIC, Kontak, atau Kota..."
                           autocomplete="off"
                           class="sup-search-input">
                </div>

                <select id="supFilterJenis" name="jenis" class="sup-select-control" aria-label="Filter Jenis Supplier">
                    <option value="">Semua Jenis</option>
                    @foreach ($jenisSupplierList as $jenis)
                        <option value="{{ $jenis->jenis_supplier_id }}" {{ ($filters['jenis'] ?? '') == $jenis->jenis_supplier_id ? 'selected' : '' }}>
                            {{ $jenis->jenis_supplier_nm }}
                        </option>
                    @endforeach
                </select>

                <select id="supFilterKota" name="kota" class="sup-select-control" aria-label="Filter Kota">
                    <option value="">Semua Kota</option>
                    @foreach ($kotaList as $kota)
                        <option value="{{ $kota }}" {{ ($filters['kota'] ?? '') === $kota ? 'selected' : '' }}>
                            {{ $kota }}
                        </option>
                    @endforeach
                </select>

                <select id="supFilterTop" name="top" class="sup-select-control" aria-label="Filter TOP">
                    <option value="">Semua TOP</option>
                    @foreach ($topList as $top)
                        <option value="{{ $top }}" {{ isset($filters['top']) && $filters['top'] !== '' && (string) $filters['top'] === (string) $top ? 'selected' : '' }}>
                            TOP {{ $top }} hari
                        </option>
                    @endforeach
                </select>

                <select id="supFilterStatus" name="status" class="sup-select-control" aria-label="Filter Status">
                    <option value="aktif" {{ $currentStatus === 'aktif' ? 'selected' : '' }}>Status: Aktif</option>
                    <option value="nonaktif" {{ $currentStatus === 'nonaktif' ? 'selected' : '' }}>Status: Nonaktif</option>
                    <option value="semua" {{ $currentStatus === 'semua' ? 'selected' : '' }}>Semua Status</option>
                </select>

                <a href="{{ route('master.supplier.index') }}"
                   id="supResetFilterBtn"
                   class="btn-sup-reset {{ $hasActiveFilter ? '' : 'is-hidden' }}">
                    Reset
                </a>
            </form>
        </div>

        <div id="supLiveFilterError" class="sup-live-error is-hidden" role="alert">
            <span>Gagal memuat daftar supplier. Periksa koneksi jaringan lalu coba lagi.</span>
            <button type="button" id="supLiveFilterRetry" class="btn-sup-retry">Coba Lagi</button>
        </div>

        <div id="supTableWrapper">
            @include('master_data.supplier.partials.table-content')
        </div>
    </div>
</div>

@include('master_data.supplier.partials.modal-import')
@include('master_data.supplier.partials.modal-delete')
@include('master_data.supplier.partials.modal-form-supplier')
@include('master_data.supplier.partials.modal-detail-supplier')
@endsection

@push('scripts')
<script>
    window.supplierIndexConfig = {
        indexUrl: "{{ route('master.supplier.index') }}",
        baseUrl: "{{ url('master-supplier') }}",
        storeUrl: "{{ route('master.supplier.store') }}",
        generateCodeUrl: "{{ url('ajax/generate-code') }}",
        storeJenisUrl: "{{ url('master-supplier/jenis') }}",
        csrfToken: "{{ csrf_token() }}",
        nextSupplierCode: @json($nextSupplierCode ?? ''),
        hasServerErrors: @json($errors->any()),
        oldModalMode: @json(old('_modal_mode', 'create')),
        oldEditSupplierId: @json(old('_edit_supplier_id', ''))
    };
</script>
<script src="{{ asset('js/master/supplier/supplier-index.js') }}?v={{ file_exists(public_path('js/master/supplier/supplier-index.js')) ? filemtime(public_path('js/master/supplier/supplier-index.js')) : time() }}"></script>
@endpush

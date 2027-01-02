@extends('layouts.app')

@section('title', 'Transfer Antar-Gudang - ERP PT Mirasa Food Industry')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/gudang/transfer/transfer-index.css') }}?v={{ file_exists(public_path('css/gudang/transfer/transfer-index.css')) ? filemtime(public_path('css/gudang/transfer/transfer-index.css')) : time() }}">
    <link rel="stylesheet" href="{{ asset('css/gudang/transfer/transfer-return-modal.css') }}?v={{ file_exists(public_path('css/gudang/transfer/transfer-return-modal.css')) ? filemtime(public_path('css/gudang/transfer/transfer-return-modal.css')) : time() }}">
@endpush

@section('content')
@php
    $currentStatus = $filters['status_st'] ?? '';
    $currentTipe = $filters['tipe_transfer'] ?? '';
    $hasActiveFilter = $hasActiveFilter ?? (!empty($filters['search']) || !empty($filters['gudang_asal_id']) || !empty($filters['gudang_tujuan_id']) || !empty($currentStatus) || !empty($currentTipe) || !empty($filters['start_date']) || !empty($filters['end_date']));
@endphp
<div class="transfer-page-wrapper">
    {{-- 1. TOP HEADER --}}
    <div class="transfer-top-header">
        <div>
            <div class="transfer-header-kicker">Gudang &amp; Logistik</div>
            <h1 class="transfer-header-title">Transfer Antar-Gudang</h1>
            <p class="transfer-header-subtitle">
                Pemindahan fisik bahan baku, kemasan, atau produk antar-lokasi simpan secara terpantau.
            </p>
        </div>

        <div class="transfer-header-actions">
            <a id="transferExportCsvBtn" href="{{ route('gudang.transfer.export', request()->query()) }}" class="btn-pill-outline">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                </svg>
                <span>Export CSV</span>
            </a>

            @if(Auth::user()?->canCreateTransfer())
                <a href="{{ route('gudang.transfer.create') }}" class="btn-pill-dark">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
                    </svg>
                    <span>Catat Transfer Baru</span>
                </a>
            @endif
        </div>
    </div>

    @if(session('success'))
        <div class="transfer-flash-banner transfer-flash-success">
            <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if(session('error'))
        <div class="transfer-flash-banner transfer-flash-error">
            <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    {{-- 2. KPI CARDS (4 KOLOM SERAGAM) --}}
    <div class="transfer-metrics-grid">
        <div class="transfer-metric-card">
            <div class="transfer-metric-top">
                <div class="transfer-metric-header-left">
                    <span class="transfer-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/>
                        </svg>
                    </span>
                    <span class="transfer-metric-label">Total Transfer</span>
                </div>
                <span class="transfer-metric-dots">&bull;&bull;&bull;</span>
            </div>
            <div class="transfer-metric-value">{{ number_format($kpiCounts['total'] ?? 0) }}</div>
            <div class="transfer-metric-footer">Seluruh dokumen mutasi aktif</div>
        </div>

        <div class="transfer-metric-card">
            <div class="transfer-metric-top">
                <div class="transfer-metric-header-left">
                    <span class="transfer-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </span>
                    <span class="transfer-metric-label">Dalam Perjalanan</span>
                </div>
                <span class="transfer-metric-dots">&bull;&bull;&bull;</span>
            </div>
            <div class="transfer-metric-value">{{ number_format($kpiCounts['in_transit'] ?? 0) }}</div>
            <div class="transfer-metric-footer">Status IN_TRANSIT &bull; Menunggu terima</div>
        </div>

        <div class="transfer-metric-card">
            <div class="transfer-metric-top">
                <div class="transfer-metric-header-left">
                    <span class="transfer-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                        </svg>
                    </span>
                    <span class="transfer-metric-label">Selesai</span>
                </div>
                <span class="transfer-metric-dots">&bull;&bull;&bull;</span>
            </div>
            <div class="transfer-metric-value">{{ number_format($kpiCounts['completed'] ?? 0) }}</div>
            <div class="transfer-metric-footer">COMPLETED &amp; POSTED</div>
        </div>

        <div class="transfer-metric-card">
            <div class="transfer-metric-top">
                <div class="transfer-metric-header-left">
                    <span class="transfer-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </span>
                    <span class="transfer-metric-label">Dibatalkan</span>
                </div>
                <span class="transfer-metric-dots">&bull;&bull;&bull;</span>
            </div>
            <div class="transfer-metric-value">{{ number_format($kpiCounts['void'] ?? 0) }}</div>
            <div class="transfer-metric-footer">Dokumen status VOID</div>
        </div>
    </div>

    {{-- 3. MAIN DATA CARD --}}
    <div class="transfer-main-card">
        <div class="transfer-control-bar">
            <div class="transfer-tabs-row">
                <div class="po-status-pills">
                    <a href="{{ route('gudang.transfer.index', array_merge(request()->except(['status_st', 'page']), ['per_page' => $perPage])) }}"
                       data-transfer-status=""
                       class="po-status-tab {{ empty($currentStatus) ? 'active' : '' }}">
                        <span>Semua</span>
                        <span class="badge-count">{{ $kpiCounts['total'] ?? 0 }}</span>
                    </a>
                    <a href="{{ route('gudang.transfer.index', array_merge(request()->except(['status_st', 'page']), ['status_st' => 'IN_TRANSIT', 'per_page' => $perPage])) }}"
                       data-transfer-status="IN_TRANSIT"
                       class="po-status-tab {{ $currentStatus === 'IN_TRANSIT' ? 'active' : '' }}">
                        <span>Perlu Diterima (In-Transit)</span>
                        <span class="badge-count">{{ $kpiCounts['in_transit'] ?? 0 }}</span>
                    </a>
                    <a href="{{ route('gudang.transfer.index', array_merge(request()->except(['status_st', 'page']), ['status_st' => 'SELESAI', 'per_page' => $perPage])) }}"
                       data-transfer-status="SELESAI"
                       class="po-status-tab {{ in_array($currentStatus, ['SELESAI', 'COMPLETED', 'POSTED'], true) ? 'active' : '' }}">
                        <span>Selesai</span>
                        <span class="badge-count">{{ $kpiCounts['completed'] ?? 0 }}</span>
                    </a>
                    <a href="{{ route('gudang.transfer.index', array_merge(request()->except(['status_st', 'page']), ['status_st' => 'VOID', 'per_page' => $perPage])) }}"
                       data-transfer-status="VOID"
                       class="po-status-tab {{ $currentStatus === 'VOID' ? 'active' : '' }}">
                        <span>Dibatalkan</span>
                        <span class="badge-count">{{ $kpiCounts['void'] ?? 0 }}</span>
                    </a>
                </div>

                <div class="transfer-view-controls">
                    <span id="transferLiveLoadingText" class="transfer-live-loading is-hidden" role="status" aria-live="polite">
                        Memuat data...
                    </span>
                    <div class="transfer-total-badge">
                        Total: <strong id="transferTotalBadgeCount">{{ number_format($transfers->total(), 0, ',', '.') }}</strong> dokumen
                    </div>
                </div>
            </div>

            <form id="formTransferFilter" method="GET" action="{{ route('gudang.transfer.index') }}" class="transfer-filter-form">
                <input type="hidden" id="transferFilterPerPage" name="per_page" value="{{ $perPage }}">

                <div class="transfer-search-wrapper">
                    <span class="transfer-search-icon" aria-hidden="true">
                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                    </span>
                    <input type="text"
                           id="transferSearchInput"
                           name="search"
                           value="{{ $filters['search'] ?? '' }}"
                           autocomplete="off"
                           class="transfer-search-input"
                           placeholder="No. Transfer / Surat Jalan / Sopir / Nopol...">
                </div>

                <div class="transfer-date-range-group">
                    <input type="date"
                           id="transferFilterStartDate"
                           name="start_date"
                           value="{{ $filters['start_date'] ?? '' }}"
                           class="transfer-date-input"
                           aria-label="Tanggal Mulai"
                           title="Dari Tanggal">
                    <span class="transfer-date-sep">s/d</span>
                    <input type="date"
                           id="transferFilterEndDate"
                           name="end_date"
                           value="{{ $filters['end_date'] ?? '' }}"
                           class="transfer-date-input"
                           aria-label="Tanggal Akhir"
                           title="Sampai Tanggal">
                </div>

                <select id="transferFilterGudangAsal" name="gudang_asal_id" class="transfer-select-control transfer-select-gudang" aria-label="Gudang Asal">
                    <option value="">Semua Gudang Asal</option>
                    @foreach ($gudangList as $gdg)
                        <option value="{{ $gdg->gudang_id }}" {{ ($filters['gudang_asal_id'] ?? '') == $gdg->gudang_id ? 'selected' : '' }}>
                            {{ $gdg->gudang_nm }} ({{ $gdg->gudang_cd }})
                        </option>
                    @endforeach
                </select>

                <select id="transferFilterGudangTujuan" name="gudang_tujuan_id" class="transfer-select-control transfer-select-gudang" aria-label="Gudang Tujuan">
                    <option value="">Semua Gudang Tujuan</option>
                    @foreach ($gudangList as $gdg)
                        <option value="{{ $gdg->gudang_id }}" {{ ($filters['gudang_tujuan_id'] ?? '') == $gdg->gudang_id ? 'selected' : '' }}>
                            {{ $gdg->gudang_nm }} ({{ $gdg->gudang_cd }})
                        </option>
                    @endforeach
                </select>

                <select id="transferFilterStatus" name="status_st" class="transfer-select-control transfer-select-status" aria-label="Status Transfer">
                    <option value="">Semua Status</option>
                    <option value="IN_TRANSIT" {{ $currentStatus === 'IN_TRANSIT' ? 'selected' : '' }}>IN_TRANSIT</option>
                    <option value="SELESAI" {{ $currentStatus === 'SELESAI' ? 'selected' : '' }}>SELESAI</option>
                    <option value="COMPLETED" {{ $currentStatus === 'COMPLETED' ? 'selected' : '' }}>COMPLETED</option>
                    <option value="POSTED" {{ $currentStatus === 'POSTED' ? 'selected' : '' }}>POSTED</option>
                    <option value="VOID" {{ $currentStatus === 'VOID' ? 'selected' : '' }}>VOID</option>
                </select>

                <select id="transferFilterTipe" name="tipe_transfer" class="transfer-select-control transfer-select-status" aria-label="Tipe Transfer">
                    <option value="">Semua Tipe</option>
                    <option value="INTERNAL" {{ $currentTipe === 'INTERNAL' ? 'selected' : '' }}>Internal</option>
                    <option value="PINJAMAN" {{ $currentTipe === 'PINJAMAN' ? 'selected' : '' }}>Pinjaman</option>
                    <option value="PENGEMBALIAN" {{ $currentTipe === 'PENGEMBALIAN' ? 'selected' : '' }}>Pengembalian</option>
                </select>

                <a href="{{ route('gudang.transfer.index') }}"
                   id="transferResetFilterBtn"
                   data-transfer-reset="true"
                   class="btn-transfer-reset {{ !empty($hasActiveFilter) ? '' : 'is-hidden' }}"
                   title="Hapus Semua Filter">
                    Reset
                </a>
            </form>
        </div>

        <div id="transferLiveFilterError" class="transfer-live-error is-hidden" role="alert">
            <span id="transferLiveFilterErrorText">Gagal memuat daftar Transfer Antar-Gudang. Periksa koneksi jaringan lalu coba lagi.</span>
            <button type="button" id="transferLiveFilterRetry" class="btn-transfer-retry">Coba Lagi</button>
        </div>

        <div id="transferTableWrapper" class="transfer-table-region">
            @include('gudang.transfer.partials.table-content')
        </div>
    </div>
</div>

@include('gudang.transfer.partials.modal-detail-transfer')
@include('gudang.transfer.partials.modal-void')
@include('gudang.transfer.partials.modal-receive')
@include('gudang.transfer.partials.modal-return-loan')
@endsection

@push('scripts')
    <script>
        window.transferConfig = {
            showUrlTemplate: "{{ route('gudang.transfer.show', ['transfer' => '__ID__']) }}",
            voidUrlTemplate: "{{ route('gudang.transfer.void', ['id' => '__ID__']) }}",
            receiveUrlTemplate: "{{ route('gudang.transfer.receive', ['id' => '__ID__']) }}",
            returnDataUrlTemplate: "{{ route('gudang.transfer.return_data', ['id' => '__ID__']) }}",
            returnStoreUrlTemplate: "{{ route('gudang.transfer.return_store', ['id' => '__ID__']) }}",
            exportCsvBaseUrl: @json(route('gudang.transfer.export')),
            canViewHarga: @json((bool) ($canViewHarga ?? false)),
            canViewNilai: @json((bool) ($canViewNilai ?? false))
        };
    </script>
    <script src="{{ asset('js/gudang/transfer/transfer-index.js') }}?v={{ file_exists(public_path('js/gudang/transfer/transfer-index.js')) ? filemtime(public_path('js/gudang/transfer/transfer-index.js')) : time() }}"></script>
    <script src="{{ asset('js/gudang/transfer/transfer-return-modal.js') }}?v={{ file_exists(public_path('js/gudang/transfer/transfer-return-modal.js')) ? filemtime(public_path('js/gudang/transfer/transfer-return-modal.js')) : time() }}"></script>
@endpush

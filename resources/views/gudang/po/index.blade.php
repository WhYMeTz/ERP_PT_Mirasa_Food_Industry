@extends('layouts.app')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/gudang/po/po-index.css') }}?v={{ file_exists(public_path('css/gudang/po/po-index.css')) ? filemtime(public_path('css/gudang/po/po-index.css')) : time() }}">
@endpush

@section('content')
<div class="po-page-wrapper">

    {{-- 1. TOP HEADER SECTION (PERSIS KAS KELUAR) --}}
    <div class="po-top-header">
        <div>
            <div class="po-header-kicker">Pengadaan &amp; Logistik</div>
            <h1 class="po-header-title">Purchase Order (PO)</h1>
            <p class="po-header-subtitle">
                Kelola dokumen pemesanan bahan baku singkong, minyak, bumbu, dan kemasan ke mitra supplier.
            </p>
        </div>

        <div class="po-header-actions">
            <a href="{{ route('gudang.terima.index') }}" class="btn-pill-outline">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                </svg>
                <span>Penerimaan (Inbound)</span>
            </a>

            @if(Auth::user()?->canCreatePo())
                <a href="{{ route('gudang.po.create') }}" class="btn-pill-dark">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4" />
                    </svg>
                    <span>Buat PO Baru</span>
                </a>
            @endif
        </div>
    </div>

    {{-- 2. METRICS CARDS (GAYA PERSIS KAS KELUAR - 5 KOLOM) --}}
    @php
        $currentStatus = $status ?? '';
    @endphp
    <div class="po-metrics-grid">
        {{-- Card 1: Semua PO --}}
        <div class="po-metric-card">
            <div class="po-metric-top">
                <div class="po-metric-header-left">
                    <span class="po-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                        </svg>
                    </span>
                    <span class="po-metric-label">Semua Dokumen PO</span>
                </div>
                <span class="po-metric-dots">&bull;&bull;&bull;</span>
            </div>
            <div class="po-metric-value" data-po-metric="all">{{ number_format($statusCounts['all'] ?? 0) }}</div>
            <div class="po-metric-footer">Total transaksi pengadaan aktif</div>
        </div>

        {{-- Card 2: Menunggu Approval --}}
        <div class="po-metric-card">
            <div class="po-metric-top">
                <div class="po-metric-header-left">
                    <span class="po-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </span>
                    <span class="po-metric-label">Menunggu Approval</span>
                </div>
                <span class="po-metric-dots">&bull;&bull;&bull;</span>
            </div>
            <div class="po-metric-value" data-po-metric="pending_approval">{{ number_format($statusCounts['pending_approval'] ?? 0) }}</div>
            <div class="po-metric-footer">Menunggu verifikasi atasan</div>
        </div>

        {{-- Card 3: Menunggu Pengiriman --}}
        <div class="po-metric-card">
            <div class="po-metric-top">
                <div class="po-metric-header-left">
                    <span class="po-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </span>
                    <span class="po-metric-label">Menunggu Kirim</span>
                </div>
                <span class="po-metric-dots">&bull;&bull;&bull;</span>
            </div>
            <div class="po-metric-value" data-po-metric="approved">{{ number_format($statusCounts['approved'] ?? 0) }}</div>
            <div class="po-metric-footer">PO disetujui &bull; Siap kirim</div>
        </div>

        {{-- Card 4: Masuk Sebagian --}}
        <div class="po-metric-card">
            <div class="po-metric-top">
                <div class="po-metric-header-left">
                    <span class="po-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 17a2 2 0 100-4 2 2 0 000 4zm10 0a2 2 0 100-4 2 2 0 000 4zM4 17h1m4 0h6m4 0h1m-1-4V6a1 1 0 00-1-1H4a1 1 0 00-1 1v7m14 0h3l2 3v1a1 1 0 01-1 1h-1m-17 0H3a1 1 0 01-1-1v-1l2-3h12" />
                        </svg>
                    </span>
                    <span class="po-metric-label">Masuk Sebagian</span>
                </div>
                <span class="po-metric-dots">&bull;&bull;&bull;</span>
            </div>
            <div class="po-metric-value" data-po-metric="partial">{{ number_format($statusCounts['partial'] ?? 0) }}</div>
            <div class="po-metric-footer">Truk tiba &bull; Ada sisa kuota</div>
        </div>

        {{-- Card 5: Selesai & Arsip --}}
        <div class="po-metric-card">
            <div class="po-metric-top">
                <div class="po-metric-header-left">
                    <span class="po-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                        </svg>
                    </span>
                    <span class="po-metric-label">Selesai &amp; Arsip</span>
                </div>
                <span class="po-metric-dots">&bull;&bull;&bull;</span>
            </div>
            <div class="po-metric-value" data-po-metric="completed">{{ number_format($statusCounts['completed'] ?? 0) }}</div>
            <div class="po-metric-footer">Pengadaan selesai &bull; Arsip tuntas</div>
        </div>
    </div>

    {{-- 3. MAIN DATA CARD (TABLE & CONTROLS) --}}
    <div class="po-main-card">
        {{-- Control Bar --}}
        <div class="po-control-bar">
            {{-- Tabs Status Row --}}
            <div class="po-tabs-row">
                <div class="po-status-pills">
                    <a href="{{ route('gudang.po.index') }}"
                       class="po-status-tab {{ empty($currentStatus) ? 'active' : '' }}">
                        <span>Semua</span>
                        <span class="badge-count" data-po-tab-count="all">{{ $statusCounts['all'] ?? 0 }}</span>
                    </a>
                    <a href="{{ route('gudang.po.index', ['status' => 'PENDING_APPROVAL']) }}"
                       class="po-status-tab {{ $currentStatus === 'PENDING_APPROVAL' ? 'active' : '' }}">
                        <span>Menunggu Approval</span>
                        <span class="badge-count" data-po-tab-count="pending_approval">{{ $statusCounts['pending_approval'] ?? 0 }}</span>
                    </a>
                    <a href="{{ route('gudang.po.index', ['status' => 'APPROVED']) }}"
                       class="po-status-tab {{ $currentStatus === 'APPROVED' ? 'active' : '' }}">
                        <span>Disetujui</span>
                        <span class="badge-count" data-po-tab-count="approved">{{ $statusCounts['approved'] ?? 0 }}</span>
                    </a>
                    <a href="{{ route('gudang.po.index', ['status' => 'PARTIAL']) }}"
                       class="po-status-tab {{ $currentStatus === 'PARTIAL' ? 'active' : '' }}">
                        <span>Masuk Sebagian</span>
                        <span class="badge-count" data-po-tab-count="partial">{{ $statusCounts['partial'] ?? 0 }}</span>
                    </a>
                    <a href="{{ route('gudang.po.index', ['status' => 'COMPLETED']) }}"
                       class="po-status-tab {{ in_array($currentStatus, ['COMPLETED', 'COMPLETED_CLOSED', 'CLOSED']) ? 'active' : '' }}">
                        <span>Selesai</span>
                        <span class="badge-count" data-po-tab-count="completed">{{ $statusCounts['completed'] ?? 0 }}</span>
                    </a>
                    <a href="{{ route('gudang.po.index', ['status' => 'REVISION']) }}"
                       class="po-status-tab {{ $currentStatus === 'REVISION' ? 'active' : '' }}">
                        <span>Perlu Revisi</span>
                        <span class="badge-count" data-po-tab-count="revision">{{ $statusCounts['revision'] ?? 0 }}</span>
                    </a>
                    <a href="{{ route('gudang.po.index', ['status' => 'REJECTED']) }}"
                       class="po-status-tab {{ $currentStatus === 'REJECTED' ? 'active' : '' }}">
                        <span>Ditolak</span>
                        <span class="badge-count" data-po-tab-count="rejected">{{ $statusCounts['rejected'] ?? 0 }}</span>
                    </a>
                <div class="po-view-controls">
                    <span id="poLiveLoadingText" class="po-live-loading is-hidden" role="status" aria-live="polite">
                        Memuat data...
                    </span>
                    <div class="po-total-badge">
                        Total PO: <strong id="poTotalBadgeCount">{{ number_format($poList->total(), 0, ',', '.') }}</strong> dokumen
                    </div>
                </div>
            </div>

            {{-- Filter Form Row --}}
            <form id="formPoFilter" action="{{ route('gudang.po.index') }}" method="GET" class="po-filter-form">
                <input type="hidden" id="poFilterPerPage" name="per_page" value="{{ $perPage ?? request('per_page', 15) }}">

                <div class="po-search-wrapper">
                    <span class="po-search-icon" aria-hidden="true">
                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                    </span>
                    <input type="text"
                           id="poSearchInput"
                           name="search"
                           value="{{ $search ?? '' }}"
                           placeholder="Cari No. PO, Supplier, atau Nama Barang..."
                           autocomplete="off"
                           class="po-search-input">
                </div>

                <div class="po-date-range-group">
                    <input type="date"
                           id="poFilterTglDari"
                           name="tgl_dari"
                           value="{{ $filters['tgl_dari'] ?? '' }}"
                           title="Tanggal PO Dari"
                           aria-label="Tanggal PO Dari"
                           class="po-date-input">
                    <span class="po-date-sep">s/d</span>
                    <input type="date"
                           id="poFilterTglSampai"
                           name="tgl_sampai"
                           value="{{ $filters['tgl_sampai'] ?? '' }}"
                           title="Tanggal PO Sampai"
                           aria-label="Tanggal PO Sampai"
                           class="po-date-input">
                </div>

                <select id="poFilterSupplier" name="supplier_id" class="po-select-control po-select-supplier" aria-label="Filter Supplier">
                    <option value="">Semua Supplier</option>
                    @foreach(($suppliers ?? collect()) as $sup)
                        <option value="{{ $sup->supplier_id }}" {{ ($filters['supplier_id'] ?? '') == $sup->supplier_id ? 'selected' : '' }}>
                            {{ $sup->supplier_nm }}
                        </option>
                    @endforeach
                </select>

                @if(isset($gudangs) && $gudangs->count() > 1)
                    <select id="poFilterGudang" name="gudang_id" class="po-select-control po-select-gudang" aria-label="Filter Gudang">
                        <option value="">Semua Gudang</option>
                        @foreach($gudangs as $gdg)
                            <option value="{{ $gdg->gudang_id }}" {{ ($filters['gudang_id'] ?? '') == $gdg->gudang_id ? 'selected' : '' }}>
                                {{ $gdg->gudang_nm }}
                            </option>
                        @endforeach
                    </select>
                @endif

                <select id="poFilterStatus" name="status" class="po-select-control po-select-status" aria-label="Filter Status">
                    <option value="">Semua Status</option>
                    <option value="PENDING_APPROVAL" {{ ($currentStatus == 'PENDING_APPROVAL') ? 'selected' : '' }}>Menunggu Approval</option>
                    <option value="REVISION" {{ ($currentStatus == 'REVISION') ? 'selected' : '' }}>Perlu Revisi Atasan</option>
                    <option value="APPROVED" {{ ($currentStatus == 'APPROVED') ? 'selected' : '' }}>Disetujui (Approved)</option>
                    <option value="PARTIAL" {{ ($currentStatus == 'PARTIAL') ? 'selected' : '' }}>Sebagian Diterima</option>
                    <option value="COMPLETED_CLOSED" {{ ($currentStatus == 'COMPLETED_CLOSED') ? 'selected' : '' }}>Selesai / Ditutup</option>
                    <option value="COMPLETED" {{ ($currentStatus == 'COMPLETED') ? 'selected' : '' }}>Selesai (Completed)</option>
                    <option value="CLOSED" {{ ($currentStatus == 'CLOSED') ? 'selected' : '' }}>Ditutup (Closed)</option>
                    <option value="REJECTED" {{ ($currentStatus == 'REJECTED') ? 'selected' : '' }}>Ditolak Atasan (Rejected)</option>
                    <option value="DRAFT" {{ ($currentStatus == 'DRAFT') ? 'selected' : '' }}>Draft</option>
                    <option value="CANCELLED" {{ ($currentStatus == 'CANCELLED') ? 'selected' : '' }}>Dibatalkan</option>
                </select>

                @php
                    $hasActivePoFilter = !empty($search) || !empty($currentStatus) || !empty($filters['tgl_dari']) || !empty($filters['tgl_sampai']) || !empty($filters['supplier_id']) || !empty($filters['gudang_id']);
                @endphp
                <a href="{{ route('gudang.po.index') }}"
                   id="poResetFilterBtn"
                   class="btn-po-reset {{ $hasActivePoFilter ? '' : 'is-hidden' }}"
                   title="Hapus Semua Filter">Reset</a>
            </form>
        </div>

        <div id="poLiveFilterError" class="po-live-error is-hidden" role="alert">
            <span id="poLiveFilterErrorText">Gagal memuat daftar Purchase Order. Periksa koneksi jaringan lalu coba lagi.</span>
            <button type="button" id="poLiveFilterRetry" class="btn-po-retry">Coba Lagi</button>
        </div>

    <div id="poTableWrapper" class="po-table-region" data-sig="{{ $initialSig ?? '' }}">
        @include('gudang.po.partials.table-content')
    </div>
</div>

{{-- MODAL DETAIL DOKUMEN PO (QUICK VIEW POPUP) --}}
@include('gudang.po.partials.modal-detail-po')

{{-- MODAL DOKUMEN FORM HACCP RESMI --}}
@include('gudang.po.partials.modal-haccp-po')

{{-- MODAL KIRIM DOKUMEN KE SUPPLIER --}}
@include('gudang.po.partials.modal-kirim-supplier')

{{-- MODAL BATALKAN SISA & SELESAIKAN PO --}}
@include('gudang.po.partials.modal-force-close')

{{-- MODAL KONFIRMASI BATALKAN & HAPUS PO --}}
@include('gudang.po.partials.modal-cancel-delete')

</div>
@endsection

@push('scripts')
<script>
    window.poConfig = {
        baseUrl: "{{ url('gudang/po') }}"
    };
    window.quickTerimaCreateRoute = "{{ route('gudang.terima.create') }}";
</script>
<script src="{{ asset('js/gudang/po/po-index.js') }}?v={{ file_exists(public_path('js/gudang/po/po-index.js')) ? filemtime(public_path('js/gudang/po/po-index.js')) : time() }}"></script>
@endpush

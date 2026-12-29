@extends('layouts.app')

@section('title', 'Pemeriksaan Mutu (QC) Inbound & HACCP - PT Mirasa')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/gudang/qc/web/qc-admin-index.css') }}?v={{ file_exists(public_path('css/gudang/qc/web/qc-admin-index.css')) ? filemtime(public_path('css/gudang/qc/web/qc-admin-index.css')) : time() }}">
@endpush

@section('content')
<div class="qc-page-wrapper">

    {{-- 1. TOP HEADER SECTION (PERSIS STANDAR PO) --}}
    <div class="qc-top-header">
        <div>
            <div class="qc-header-kicker">PENJAMINAN MUTU &amp; LOGISTIK</div>
            <h1 class="qc-header-title">Pemeriksaan Mutu (QC) Inbound &amp; HACCP</h1>
            <p class="qc-header-subtitle">
                Monitoring hasil sampling kedatangan bahan baku, arsip lembar mutu HACCP, serta serah terima penarikan ke Gudang (GRN).
            </p>
        </div>

        <div class="qc-header-actions">
            <a href="{{ route('qc.inbound.index', ['status_qc' => 'SIAP_GUDANG']) }}" class="btn-pill-outline" title="Lihat antrean bahan baku yang lolos uji dan siap ditarik ke GRN">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                </svg>
                <span>Antrean Siap Gudang</span>
            </a>

            @if (Auth::user()?->canCreateQcMobile() || Auth::user()?->canCreateQc())
                <a href="{{ route('qc.inbound.create') }}" class="btn-pill-dark" title="Buka form inspeksi penerimaan bahan di lapangan">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4" />
                    </svg>
                    <span>+ Rekam QC Lapangan</span>
                </a>
            @endif
        </div>
    </div>

    {{-- 2. 5 KARTU METRIK OPERASIONAL (GAYA STANDAR PO 5 KOLOM) --}}
    @php
        $curStatus = $filters['status_qc'] ?? '';
    @endphp
    <div class="qc-metrics-grid">
        {{-- Card 1: Semua QC (Aktif Default jika filter status kosong) --}}
        <div class="qc-metric-card {{ empty($curStatus) ? 'is-active' : '' }}">
            <div class="qc-metric-top">
                <div class="qc-metric-header-left">
                    <span class="qc-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                        </svg>
                    </span>
                    <span class="qc-metric-label">Semua Dokumen</span>
                </div>
                <span class="qc-metric-dots">&bull;&bull;&bull;</span>
            </div>
            <div class="qc-metric-value" data-qc-metric="total">{{ number_format($inspeksiList->total() ?? 0) }}</div>
            <div class="qc-metric-footer">Total tiket sampling tercatat</div>
        </div>

        {{-- Card 2: Siap Ditarik GRN --}}
        <div class="qc-metric-card {{ $curStatus === 'SIAP_GUDANG' ? 'is-active' : '' }}">
            <div class="qc-metric-top">
                <div class="qc-metric-header-left">
                    <span class="qc-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </span>
                    <span class="qc-metric-label">Siap Ditarik GRN</span>
                </div>
                <span class="qc-metric-dots">&bull;&bull;&bull;</span>
            </div>
            <div class="qc-metric-value" data-qc-metric="siap">{{ number_format($countSiap ?? 0) }}</div>
            <div class="qc-metric-footer">Lolos sampling &bull; Siap bongkar</div>
        </div>

        {{-- Card 3: Menunggu Pengujian 2 --}}
        <div class="qc-metric-card {{ $curStatus === 'MENUNGGU_UJI_2' ? 'is-active' : '' }}">
            <div class="qc-metric-top">
                <div class="qc-metric-header-left">
                    <span class="qc-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z" />
                        </svg>
                    </span>
                    <span class="qc-metric-label">Menunggu Uji 2</span>
                </div>
                <span class="qc-metric-dots">&bull;&bull;&bull;</span>
            </div>
            <div class="qc-metric-value" data-qc-metric="menunggu_uji_2">{{ number_format($countMenungguUji2 ?? 0) }}</div>
            <div class="qc-metric-footer">Truk singkong siap uji sisa bak</div>
        </div>

        {{-- Card 4: Masuk Penuh (GRN) --}}
        <div class="qc-metric-card {{ $curStatus === 'DITERIMA_GUDANG' ? 'is-active' : '' }}">
            <div class="qc-metric-top">
                <div class="qc-metric-header-left">
                    <span class="qc-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                        </svg>
                    </span>
                    <span class="qc-metric-label">Masuk Penuh (GRN)</span>
                </div>
                <span class="qc-metric-dots">&bull;&bull;&bull;</span>
            </div>
            <div class="qc-metric-value" data-qc-metric="selesai">{{ number_format($countSelesai ?? 0) }}</div>
            <div class="qc-metric-footer">Telah terbit bukti terima (GRN)</div>
        </div>

        {{-- Card 5: Ditolak / Masuk Parsial (Bebas Emoji, Ikon SVG Alert Monokromatik) --}}
        <div class="qc-metric-card {{ in_array($curStatus, ['DITERIMA_PARSIAL', 'DITOLAK_PARSIAL', 'DITOLAK_TOTAL']) ? 'is-active' : '' }}">
            <div class="qc-metric-top">
                <div class="qc-metric-header-left">
                    <span class="qc-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                        </svg>
                    </span>
                    <span class="qc-metric-label">Ditolak / Parsial</span>
                </div>
                <span class="qc-metric-dots">&bull;&bull;&bull;</span>
            </div>
            <div class="qc-metric-value" data-qc-metric="parsial_reject">{{ number_format(($countParsial ?? 0) + ($countReject ?? 0)) }}</div>
            <div class="qc-metric-footer">Ada muatan ditolak / Berita Acara</div>
        </div>
    </div>

    {{-- 3. MAIN DATA CARD (TABLE & CONTROLS STANDAR PO) --}}
    <div class="qc-main-card">
        {{-- Control Bar --}}
        <div class="qc-control-bar">
            {{-- Tabs Status Row --}}
            <div class="qc-tabs-row">
                <div class="qc-status-pills">
                    <a href="{{ route('qc.inbound.index') }}"
                       data-qc-status=""
                       class="qc-status-tab {{ empty($curStatus) ? 'active' : '' }}">
                        <span>Semua</span>
                        <span class="badge-count" data-qc-tab-count="total">{{ $inspeksiList->total() }}</span>
                    </a>
                    <a href="{{ route('qc.inbound.index', ['status_qc' => 'SIAP_GUDANG']) }}"
                       data-qc-status="SIAP_GUDANG"
                       class="qc-status-tab {{ $curStatus === 'SIAP_GUDANG' ? 'active' : '' }}">
                        <span>Siap Ditarik GRN</span>
                        <span class="badge-count" data-qc-tab-count="siap">{{ $countSiap ?? 0 }}</span>
                    </a>
                    <a href="{{ route('qc.inbound.index', ['status_qc' => 'MENUNGGU_UJI_2']) }}"
                       data-qc-status="MENUNGGU_UJI_2"
                       class="qc-status-tab {{ $curStatus === 'MENUNGGU_UJI_2' ? 'active' : '' }}">
                        <span>Menunggu Uji 2</span>
                        <span class="badge-count" data-qc-tab-count="menunggu_uji_2">{{ $countMenungguUji2 ?? 0 }}</span>
                    </a>
                    <a href="{{ route('qc.inbound.index', ['status_qc' => 'DITERIMA_GUDANG']) }}"
                       data-qc-status="DITERIMA_GUDANG"
                       class="qc-status-tab {{ $curStatus === 'DITERIMA_GUDANG' ? 'active' : '' }}">
                        <span>Selesai (GRN Penuh)</span>
                        <span class="badge-count" data-qc-tab-count="selesai">{{ $countSelesai ?? 0 }}</span>
                    </a>
                    <a href="{{ route('qc.inbound.index', ['status_qc' => 'DITERIMA_PARSIAL']) }}"
                       data-qc-status="DITERIMA_PARSIAL"
                       class="qc-status-tab {{ in_array($curStatus, ['DITERIMA_PARSIAL', 'DITOLAK_PARSIAL', 'PARSIAL', 'DITOLAK_TOTAL']) ? 'active' : '' }}">
                        <span>Ditolak / Parsial</span>
                        <span class="badge-count" data-qc-tab-count="parsial_reject">{{ ($countParsial ?? 0) + ($countReject ?? 0) }}</span>
                    </a>
                </div>

                <div class="qc-view-controls">
                    <span id="qcLiveLoadingText" class="qc-live-loading is-hidden" role="status" aria-live="polite">
                        Memuat data...
                    </span>
                    <div class="qc-total-badge">
                        Total QC: <strong id="qcTotalBadgeCount">{{ number_format($inspeksiList->total(), 0, ',', '.') }}</strong> dokumen
                    </div>
                    <button type="button"
                            id="btnToggleAllDrawersControl"
                            onclick="toggleAllDrawers()"
                            class="btn-pill-outline btn-qc-toggle-drawers"
                            title="Buka atau tutup seluruh panel rincian audit secara serentak">
                        <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 8V4m0 0h4M4 4l5 5m11-1V4m0 0h-4m4 0l-5 5M4 16v4m0 0h4m-4 0l5-5m11 5l-5-5m5 5v-4m0 4h-4"/></svg>
                        <span id="btnToggleAllTextLabel">Buka Semua Rincian</span>
                    </button>
                </div>
            </div>

            {{-- Row 2: Search & Filter Form 1 Baris (Live Filter Otomatis) --}}
            @php
                $hasActiveFilter = !empty($filters['search'])
                    || !empty($filters['kategori_barang'])
                    || !empty($filters['status_qc'])
                    || !empty($filters['supplier_id']);
            @endphp
            <form id="formQcFilter" action="{{ route('qc.inbound.index') }}" method="GET" class="qc-filter-form">
                <input type="hidden" id="qcFilterPerPage" name="per_page" value="{{ $perPage ?? 15 }}">

                <div class="qc-search-wrapper">
                    <span class="qc-search-icon" aria-hidden="true">
                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                    </span>
                    <input type="text"
                           id="qcSearchInput"
                           name="search"
                           value="{{ $filters['search'] ?? '' }}"
                           placeholder="Cari nomor QC, plat truk, supplier, sopir..."
                           autocomplete="off"
                           class="qc-search-input">
                </div>

                <select id="qcFilterKategori" name="kategori_barang" class="qc-select-control qc-select-kategori" aria-label="Filter Komoditas">
                    <option value="">Semua Komoditas</option>
                    <optgroup label="Bahan Baku (2 Tahap)">
                        <option value="SINGKONG" {{ ($filters['kategori_barang'] ?? '') === 'SINGKONG' ? 'selected' : '' }}>Singkong</option>
                    </optgroup>
                    <optgroup label="Bahan Penolong (1 Tahap)">
                        <option value="MINYAK" {{ ($filters['kategori_barang'] ?? '') === 'MINYAK' ? 'selected' : '' }}>Minyak Goreng</option>
                        <option value="PLASTIK" {{ ($filters['kategori_barang'] ?? '') === 'PLASTIK' ? 'selected' : '' }}>Plastik Kemasan</option>
                        <option value="KARTON" {{ ($filters['kategori_barang'] ?? '') === 'KARTON' ? 'selected' : '' }}>Karton Box</option>
                        <option value="MSG" {{ ($filters['kategori_barang'] ?? '') === 'MSG' ? 'selected' : '' }}>MSG</option>
                        <option value="GARAM" {{ ($filters['kategori_barang'] ?? '') === 'GARAM' ? 'selected' : '' }}>Garam</option>
                        <option value="PERENYAH" {{ ($filters['kategori_barang'] ?? '') === 'PERENYAH' ? 'selected' : '' }}>Perenyah</option>
                    </optgroup>
                </select>

                <select id="qcFilterStatus" name="status_qc" class="qc-select-control qc-select-status" aria-label="Filter Status QC">
                    <option value="">Semua Status</option>
                    <option value="SIAP_GUDANG" {{ ($filters['status_qc'] ?? '') === 'SIAP_GUDANG' ? 'selected' : '' }}>Siap Gudang</option>
                    <option value="MENUNGGU_UJI_2" {{ ($filters['status_qc'] ?? '') === 'MENUNGGU_UJI_2' ? 'selected' : '' }}>Menunggu Uji 2</option>
                    <option value="DITERIMA_GUDANG" {{ ($filters['status_qc'] ?? '') === 'DITERIMA_GUDANG' ? 'selected' : '' }}>Selesai Masuk (GRN Penuh)</option>
                    <option value="DITERIMA_PARSIAL" {{ in_array(($filters['status_qc'] ?? ''), ['DITERIMA_PARSIAL', 'DITOLAK_PARSIAL', 'PARSIAL']) ? 'selected' : '' }}>Ditolak / Masuk Parsial</option>
                    <option value="DITOLAK_TOTAL" {{ ($filters['status_qc'] ?? '') === 'DITOLAK_TOTAL' ? 'selected' : '' }}>Ditolak Total (Reject)</option>
                </select>

                <select id="qcFilterSupplier" name="supplier_id" class="qc-select-control qc-select-supplier" aria-label="Filter Supplier">
                    <option value="">Semua Supplier</option>
                    @foreach ($suppliers as $s)
                        <option value="{{ $s->supplier_id }}" {{ ($filters['supplier_id'] ?? '') == $s->supplier_id ? 'selected' : '' }}>
                            {{ $s->supplier_nm }}
                        </option>
                    @endforeach
                </select>

                <a href="{{ route('qc.inbound.index') }}"
                   id="qcResetFilterBtn"
                   data-qc-reset="true"
                   class="btn-qc-reset {{ $hasActiveFilter ? '' : 'is-hidden' }}"
                   title="Hapus Semua Filter">Reset</a>
            </form>
        </div>

        <div id="qcLiveFilterError" class="qc-live-error is-hidden" role="alert">
            <span id="qcLiveFilterErrorText">Gagal memuat daftar QC Inbound. Periksa koneksi jaringan lalu coba lagi.</span>
            <button type="button" id="qcLiveFilterRetry" class="btn-qc-retry">Coba Lagi</button>
        </div>

        <div id="qcTableWrapper" class="qc-table-region" data-sig="{{ $initialSig ?? '' }}">
            @include('gudang.qc.web.partials.table-content')
        </div>
    </div>

</div>

{{-- MODAL KONFIRMASI HAPUS --}}
@include('gudang.qc.partials.common.modal-delete')

{{-- MODAL POPUP PREVIEW DOKUMEN HACCP --}}
@include('gudang.qc.partials.common.modal-preview-haccp')

{{-- MODAL POPUP PREVIEW BERITA ACARA PENOLAKAN --}}
@include('gudang.qc.partials.common.modal-preview-berita-acara')

@endsection

@push('scripts')
    <script src="{{ asset('js/gudang/qc/web/qc-admin-index.js') }}?v={{ file_exists(public_path('js/gudang/qc/web/qc-admin-index.js')) ? filemtime(public_path('js/gudang/qc/web/qc-admin-index.js')) : time() }}"></script>
    @if (request('direct_print'))
        <script>
            window.addEventListener('DOMContentLoaded', () => {
                setTimeout(() => {
                    if (typeof directPrintHaccp === 'function') {
                        directPrintHaccp('{{ request('direct_print') }}');
                    }
                }, 400);
            });
        </script>
    @endif
@endpush

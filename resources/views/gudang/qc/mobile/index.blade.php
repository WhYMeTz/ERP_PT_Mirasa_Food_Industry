@extends('layouts.qc-mobile')

@section('title', 'Riwayat & Tiket QC Bahan Masuk - PT Mirasa')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/gudang/qc/mobile/qc-index.css') }}?v={{ filemtime(public_path('css/gudang/qc/mobile/qc-index.css')) }}">
@endpush

@section('content')
<div id="qcIndexWrapper">
    {{-- HEADER HALAMAN (CLEAN ENTERPRISE MOBILE HEADER CARD) --}}
    <div class="qc-index-header">
        <div class="qc-index-title-row">
            <h1 class="qc-index-title">
                <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/></svg>
                <span>Riwayat Tiket QC</span>
            </h1>

            <div class="qc-header-actions">
                @if (Auth::user()?->isSuperAdmin())
                    <a href="{{ route('qc.inbound.index', ['view' => 'desktop']) }}" class="btn-qc-switch-desktop" title="Buka Mode Tampilan Web ERP Desktop">
                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                        <span>Mode Web</span>
                    </a>
                @endif

                @if (Auth::user()?->canCreateQcMobile())
                    <a href="{{ route('qc.inbound.create_pengujian_2') }}" class="btn-qc-p2-inline" title="Input Pengujian II Produksi (Uji Wajan/Fryer)">
                        <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/></svg>
                        <span>QC 2</span>
                    </a>
                    <a href="{{ route('qc.inbound.create') }}" class="qc-btn-create-inline" title="Buat Tiket QC 1 Kedatangan Baru">
                        <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/></svg>
                        <span>QC 1</span>
                    </a>
                @endif
            </div>
        </div>
        <p class="qc-index-subtitle">
            Sampling mutu kedatangan bahan &bull; Tim QC Lapangan
        </p>
    </div>

    @php
        $currKat = strtoupper((string) ($filters['kategori_barang'] ?? ''));
        $currSts = strtoupper((string) ($filters['status_qc'] ?? ''));
        $currTahap = strtoupper((string) ($filters['tahap_uji'] ?? ''));
        $currSearch = (string) ($filters['search'] ?? '');
        $hasActiveFilter = $currKat !== '' || $currSts !== '' || $currTahap !== '' || $currSearch !== '';

        $buildStatusUrl = function (?string $status = null) use ($currKat, $currTahap, $currSearch) {
            return route('qc.inbound.index', array_filter([
                'view' => 'mobile',
                'status_qc' => $status,
                'kategori_barang' => $currKat !== '' ? $currKat : null,
                'tahap_uji' => $currTahap !== '' ? $currTahap : null,
                'search' => $currSearch !== '' ? $currSearch : null,
            ], fn ($v) => $v !== null && $v !== ''));
        };
    @endphp

    {{-- BARIS 1: QUICK STATUS SEGMENTED BAR --}}
    <div class="qc-quick-status-bar">
        <a href="{{ $buildStatusUrl(null) }}" class="qc-status-tab status-all {{ $currSts === '' ? 'active' : '' }}">
            <span>Semua</span>
        </a>

        <a href="{{ $buildStatusUrl('SIAP_GUDANG') }}" class="qc-status-tab status-siap {{ $currSts === 'SIAP_GUDANG' ? 'active' : '' }}">
            <span class="status-dot dot-amber"></span>
            <span>Siap Gudang</span>
        </a>

        <a href="{{ $buildStatusUrl('DITERIMA_GUDANG') }}" class="qc-status-tab status-masuk {{ $currSts === 'DITERIMA_GUDANG' ? 'active' : '' }}">
            <span class="status-dot dot-emerald"></span>
            <span>Masuk</span>
        </a>

        <a href="{{ $buildStatusUrl('DITOLAK_TOTAL') }}" class="qc-status-tab status-tolak {{ $currSts === 'DITOLAK_TOTAL' ? 'active' : '' }}">
            <span class="status-dot dot-red"></span>
            <span>Ditolak</span>
        </a>
    </div>

    {{-- BARIS 2: PENCARIAN & 2 DROPDOWN FILTER SEJAJAR --}}
    <div class="qc-search-card">
        <form action="{{ route('qc.inbound.index') }}" method="GET" class="qc-search-form">
            <input type="hidden" name="view" value="mobile">
            <input type="hidden" name="status_qc" value="{{ $filters['status_qc'] ?? '' }}">

            <div class="qc-search-row">
                <div class="qc-search-input-wrap">
                    <svg class="qc-search-icon" width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                    <input type="text" name="search" class="qc-search-input" placeholder="Cari No Tiket, Plat Truk, Sopir, Supplier..." value="{{ $currSearch }}">
                </div>

                <button type="submit" class="qc-search-btn">Cari</button>

                @if ($hasActiveFilter)
                    <a href="{{ route('qc.inbound.index', ['view' => 'mobile']) }}" class="qc-search-btn-reset">Reset</a>
                @endif
            </div>

            <div class="qc-filter-dropdowns">
                <select name="kategori_barang" class="qc-filter-select {{ $currKat !== '' ? 'is-active' : '' }}" onchange="this.form.submit()" aria-label="Filter Kategori Bahan">
                    <option value="">Semua Bahan</option>
                    <option value="SINGKONG" {{ $currKat === 'SINGKONG' ? 'selected' : '' }}>Singkong</option>
                    <option value="MINYAK" {{ $currKat === 'MINYAK' ? 'selected' : '' }}>Minyak</option>
                    <option value="PLASTIK" {{ $currKat === 'PLASTIK' ? 'selected' : '' }}>Plastik</option>
                    <option value="KARTON" {{ $currKat === 'KARTON' ? 'selected' : '' }}>Karton</option>
                    <option value="MSG" {{ $currKat === 'MSG' ? 'selected' : '' }}>MSG</option>
                    <option value="GARAM" {{ $currKat === 'GARAM' ? 'selected' : '' }}>Garam</option>
                    <option value="PERENYAH" {{ $currKat === 'PERENYAH' ? 'selected' : '' }}>Perenyah</option>
                    <option value="BUMBU" {{ $currKat === 'BUMBU' ? 'selected' : '' }}>Bumbu</option>
                </select>

                <select name="tahap_uji" class="qc-filter-select {{ $currTahap !== '' ? 'is-active' : '' }}" onchange="this.form.submit()" aria-label="Filter Tahap Uji">
                    <option value="">Semua Tahap</option>
                    <option value="PENGUJIAN_1" {{ $currTahap === 'PENGUJIAN_1' ? 'selected' : '' }}>Pengujian I</option>
                    <option value="PENGUJIAN_2" {{ $currTahap === 'PENGUJIAN_2' ? 'selected' : '' }}>Pengujian II</option>
                </select>
            </div>
        </form>
    </div>

    {{-- CARD FEED KHUSUS SMARTPHONE / TIM QC LAPANGAN --}}
    <div id="qcMobileListWrapper" data-sig="{{ $initialSig ?? '' }}">
        @include('gudang.qc.mobile.partials.list-content', compact('inspeksiList', 'perPage'))
    </div>
</div>

{{-- MODAL KONFIRMASI HAPUS --}}
@include('gudang.qc.partials.common.modal-delete')

{{-- MODAL UJI GORENG FRYER --}}
@include('gudang.qc.partials.singkong.modal-uji-fryer')

@endsection

@push('scripts')
    <script src="{{ asset('js/gudang/qc/mobile/qc-index.js') }}?v={{ filemtime(public_path('js/gudang/qc/mobile/qc-index.js')) }}"></script>
@endpush

@extends('layouts.app')

@section('title', 'Buku Rekapitulasi Stok Harian & Nilai Persediaan - ERP PT Mirasa')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/gudang/stok/stok-rekap.css') }}?v={{ file_exists(public_path('css/gudang/stok/stok-rekap.css')) ? filemtime(public_path('css/gudang/stok/stok-rekap.css')) : time() }}">
@endpush

@section('content')
<div class="rekap-page-wrapper">

    {{-- 1. TOP HEADER SECTION --}}
    <div class="rekap-top-header">
        <div>
            <div class="rekap-header-kicker">Gudang &amp; Logistik / Rekapitulasi Stok</div>
            <h1 class="rekap-header-title">Buku Rekapitulasi Stok Harian &amp; Nilai Persediaan</h1>
            <p class="rekap-header-subtitle">
                Monitoring saldo awal, mutasi masuk/keluar, saldo penutupan harian, dan estimasi nilai persediaan barang.
            </p>
        </div>

        <div class="rekap-header-actions">
            <a id="rekapExportExcelBtn"
               href="{{ route('gudang.stok.rekap.export-excel', request()->all()) }}"
               class="btn-pill-outline"
               title="Download Rekap Stok format Excel (.xlsx)">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
                <span>Export Excel</span>
            </a>

            <a id="rekapExportPdfBtn"
               href="{{ route('gudang.stok.rekap.export-pdf', request()->all()) }}"
               target="_blank"
               class="btn-pill-outline"
               title="Buka &amp; Cetak Laporan Rekapitulasi Dokumen PDF Resmi">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                </svg>
                <span>Export PDF</span>
            </a>

            <a href="{{ route('gudang.stok.index') }}"
               class="btn-pill-dark"
               title="Kembali ke halaman Lacak Stok &amp; pemantauan batch FIFO">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                </svg>
                <span>Kembali ke Lacak Stok</span>
            </a>
        </div>
    </div>

    {{-- 2. KPI SUMMARY CARDS --}}
    <div id="rekapKpiWrapper">
        @include('gudang.stok.partials.rekap-kpi-cards')
    </div>

    {{-- 3. MAIN CARD (CONTROL BAR + TABLE + PAGINATION) --}}
    <div class="rekap-main-card">
        <div class="rekap-control-bar">

            {{-- Baris 1: Tab Switcher Pill & Quick Snapshot Date Navigation --}}
            <div class="rekap-tabs-row">
                <div class="po-status-pills" role="tablist" aria-label="Kategori Rekap Stok">
                    <a href="{{ route('gudang.stok.rekap', array_merge(request()->except(['tab', 'page', 'jenis_cd', 'status']), ['tab' => 'bahan', 'jenis_cd' => 'all'])) }}"
                       data-rekap-tab="bahan"
                       class="po-status-tab {{ $tab === 'bahan' ? 'active' : '' }}"
                       role="tab"
                       aria-selected="{{ $tab === 'bahan' ? 'true' : 'false' }}">
                        <span>Bahan Baku &amp; Penolong</span>
                        <span class="badge-count">BB &middot; BP</span>
                    </a>
                    <a href="{{ route('gudang.stok.rekap', array_merge(request()->except(['tab', 'page', 'jenis_cd', 'status']), ['tab' => 'hasil_produksi', 'jenis_cd' => 'all'])) }}"
                       data-rekap-tab="hasil_produksi"
                       class="po-status-tab {{ $tab === 'hasil_produksi' ? 'active' : '' }}"
                       role="tab"
                       aria-selected="{{ $tab === 'hasil_produksi' ? 'true' : 'false' }}">
                        <span>Hasil Produksi</span>
                        <span class="badge-count">FG &middot; WIP</span>
                    </a>
                </div>

                <div class="rekap-view-controls">
                    <span id="rekapLiveLoadingText" class="rekap-live-loading is-hidden" role="status" aria-live="polite">
                        Memuat data...
                    </span>
                    <div class="rekap-total-badge">
                        Total: <strong id="rekapTotalBadgeCount">{{ number_format($rekapList->total(), 0, ',', '.') }}</strong> item
                    </div>
                    <div class="rekap-date-nav-group">
                        <span class="rekap-date-display">
                            <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                            </svg>
                            <span id="rekapDateDisplayText">{{ $formattedDateIndo }}</span>
                        </span>
                        <a id="rekapPrevDateBtn"
                           href="{{ route('gudang.stok.rekap', array_merge(request()->except('page'), ['tanggal' => $prevDate])) }}"
                           data-rekap-date="{{ $prevDate }}"
                           class="btn-pill-outline btn-pill-xs"
                           title="Mundur satu hari ({{ $prevDate }})">
                            &laquo; Kemarin
                        </a>
                        <a id="rekapNextDateBtn"
                           href="{{ route('gudang.stok.rekap', array_merge(request()->except('page'), ['tanggal' => $nextDate])) }}"
                           data-rekap-date="{{ $nextDate }}"
                           class="btn-pill-outline btn-pill-xs"
                           title="Maju satu hari ({{ $nextDate }})">
                            Besok &raquo;
                        </a>
                        <a id="rekapTodayDateBtn"
                           href="{{ route('gudang.stok.rekap', array_merge(request()->except('page'), ['tanggal' => date('Y-m-d')])) }}"
                           data-rekap-date="{{ date('Y-m-d') }}"
                           class="btn-pill-dark btn-pill-xs {{ $isToday ? 'is-hidden' : '' }}"
                           title="Kembali ke posisi hari ini">
                            Hari Ini
                        </a>
                    </div>
                </div>
            </div>

            {{-- Baris 2: Filter Form 1 Baris (Live Filter Otomatis) --}}
            <form action="{{ route('gudang.stok.rekap') }}" method="GET" class="rekap-filter-form" id="tableFilterForm">
                <input type="hidden" id="rekapFilterTab" name="tab" value="{{ $tab }}">

                <div class="rekap-search-wrapper">
                    <span class="rekap-search-icon" aria-hidden="true">
                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                    </span>
                    <input type="text"
                           id="rekapSearchInput"
                           name="search"
                           class="rekap-search-input"
                           placeholder="Cari kode atau nama barang..."
                           autocomplete="off"
                           value="{{ request('search') }}">
                </div>

                <input type="date"
                       id="rekapDatePicker"
                       name="tanggal"
                       value="{{ $tanggal }}"
                       class="rekap-date-input"
                       aria-label="Tanggal Snapshot"
                       title="Pilih tanggal snapshot persediaan">

                <select id="rekapGudangSelect" name="gudang_id" class="rekap-select-control rekap-select-gudang" aria-label="Filter Lokasi Gudang">
                    <option value="">Semua Lokasi Gudang</option>
                    @foreach($gudangList as $g)
                        <option value="{{ $g->gudang_id }}" {{ (string)request('gudang_id') === (string)$g->gudang_id ? 'selected' : '' }}>
                            {{ $g->display_name }}
                        </option>
                    @endforeach
                </select>

                <select id="rekapJenisSelect" name="jenis_cd" class="rekap-select-control rekap-select-jenis" aria-label="Filter Kategori">
                    @if($tab === 'hasil_produksi')
                        <option value="all" {{ request('jenis_cd', 'all') === 'all' ? 'selected' : '' }}>Semua Hasil Produksi</option>
                        <option value="FG" {{ request('jenis_cd') === 'FG' ? 'selected' : '' }}>Barang Jadi (FG)</option>
                        <option value="WIP" {{ request('jenis_cd') === 'WIP' ? 'selected' : '' }}>Setengah Jadi / Berko (WIP)</option>
                    @else
                        <option value="all" {{ request('jenis_cd', 'all') === 'all' ? 'selected' : '' }}>Semua Bahan</option>
                        <option value="BB" {{ in_array(request('jenis_cd'), ['BB', 'RAW']) ? 'selected' : '' }}>Bahan Baku (BB)</option>
                        <option value="BP" {{ request('jenis_cd') === 'BP' ? 'selected' : '' }}>Penolong (BP)</option>
                        <option value="PACK" {{ request('jenis_cd') === 'PACK' ? 'selected' : '' }}>Kemasan (PACK)</option>
                        <option value="SUPP" {{ request('jenis_cd') === 'SUPP' ? 'selected' : '' }}>Bumbu (SUPP)</option>
                    @endif
                </select>

                <select id="rekapStatusSelect" name="status" class="rekap-select-control rekap-select-status" aria-label="Filter Status Stok">
                    <option value="all" {{ request('status', 'all') === 'all' ? 'selected' : '' }}>Semua Status</option>
                    <option value="habis" {{ request('status') === 'habis' ? 'selected' : '' }}>Habis ({{ $totals['sku_habis'] }})</option>
                    <option value="rendah" {{ in_array(request('status'), ['rendah', 'sedang']) ? 'selected' : '' }}>Rendah ({{ $totals['sku_rendah'] }})</option>
                    <option value="bergerak" {{ request('status') === 'bergerak' ? 'selected' : '' }}>Mutasi Hari Ini</option>
                </select>

                <a href="{{ route('gudang.stok.rekap', ['tab' => $tab, 'tanggal' => $tanggal]) }}"
                   id="rekapResetFilterBtn"
                   data-rekap-reset="true"
                   class="btn-rekap-reset {{ !empty($hasActiveFilter) ? '' : 'is-hidden' }}"
                   title="Reset filter pencarian">
                    Reset
                </a>
            </form>
        </div>

        <div id="rekapLiveFilterError" class="rekap-live-error is-hidden" role="alert">
            <span id="rekapLiveFilterErrorText">Gagal memuat Rekap Stok. Periksa koneksi jaringan lalu coba lagi.</span>
            <button type="button" id="rekapLiveFilterRetry" class="btn-rekap-retry">Coba Lagi</button>
        </div>

        <div id="rekapTableWrapper" class="rekap-table-region">
            @include('gudang.stok.partials.rekap-table-content')
        </div>
    </div>
</div>
@endsection

@push('scripts')
    <script>
        window.appConfig = {
            exportExcelBaseUrl: @json(route('gudang.stok.rekap.export-excel')),
            exportPdfBaseUrl: @json(route('gudang.stok.rekap.export-pdf'))
        };
    </script>
    <script src="{{ asset('js/gudang/stok/stok-rekap.js') }}?v={{ file_exists(public_path('js/gudang/stok/stok-rekap.js')) ? filemtime(public_path('js/gudang/stok/stok-rekap.js')) : time() }}"></script>
@endpush

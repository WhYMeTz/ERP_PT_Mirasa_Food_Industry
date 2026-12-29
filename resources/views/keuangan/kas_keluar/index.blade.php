@extends('layouts.app')

@section('title', 'Kas Keluar (Biaya Harian) - ERP PT Mirasa')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/keuangan/kas_keluar/kas-keluar-index.css') }}?v={{ file_exists(public_path('css/keuangan/kas_keluar/kas-keluar-index.css')) ? filemtime(public_path('css/keuangan/kas_keluar/kas-keluar-index.css')) : time() }}">
@endpush

@section('content')
@php
    $activeStatus = strtoupper((string) ($filters['status_cd'] ?? ''));
    $activePerPage = $perPage ?? ($filters['per_page'] ?? 15);
    $hasActiveBkkFilter = $hasActiveBkkFilter ?? (
        trim((string) ($filters['search'] ?? '')) !== ''
        || $activeStatus !== ''
        || !empty($filters['kategori'])
        || !empty($filters['kas_bank_id'])
        || !empty($filters['metode_bayar'])
        || !empty($filters['tgl_mulai'])
        || !empty($filters['tgl_selesai'])
    );
@endphp

<div class="bkk-page-wrapper">

    <div class="bkk-top-header">
        <div>
            <div class="bkk-header-kicker">Kas &amp; Perbankan Operasional</div>
            <h1 class="bkk-header-title">Kas Keluar (Biaya Harian)</h1>
            <p class="bkk-header-subtitle">
                Pencatatan pengeluaran operasional pabrik harian (BKK) dan antrean verifikasi akuntansi.
            </p>
        </div>

        <div class="bkk-header-actions">
            <a href="{{ route('keuangan.bayar.index') }}" class="btn-pill-outline">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z" />
                </svg>
                <span>Bayar Hutang Supplier</span>
            </a>

            @if (Auth::user()?->canCreateBayarHutang() ?? false)
                <a href="{{ route('keuangan.kas_keluar.create') }}" class="btn-pill-dark">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4" />
                    </svg>
                    <span>Catat Kas Keluar</span>
                </a>
            @endif
        </div>
    </div>

    @if (session('success'))
        <div class="bkk-alert-banner is-success" role="status">
            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
            </svg>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if (session('error'))
        <div class="bkk-alert-banner is-danger" role="alert">
            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
            </svg>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    @if (isset($errors) && $errors->any())
        <div class="bkk-alert-banner is-danger" role="alert">
            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
            </svg>
            <span>{{ $errors->first() }}</span>
        </div>
    @endif

    <div class="bkk-metrics-grid">
        <div class="bkk-metric-card">
            <div class="bkk-metric-top">
                <div class="bkk-metric-header-left">
                    <span class="bkk-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                        </svg>
                    </span>
                    <span class="bkk-metric-label">Total Transaksi</span>
                </div>
                <span class="bkk-metric-dots" aria-hidden="true">&bull;&bull;&bull;</span>
            </div>
            <div class="bkk-metric-value">{{ number_format($countOperasional, 0, ',', '.') }}</div>
            <div class="bkk-metric-footer">
                {{ number_format($countDraft, 0, ',', '.') }} menunggu verifikasi
            </div>
        </div>

        <div class="bkk-metric-card">
            <div class="bkk-metric-top">
                <div class="bkk-metric-header-left">
                    <span class="bkk-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </span>
                    <span class="bkk-metric-label">Menunggu Jurnal</span>
                </div>
                <span class="bkk-metric-dots" aria-hidden="true">&bull;&bull;&bull;</span>
            </div>
            <div class="bkk-metric-value">{{ number_format($countDraft, 0, ',', '.') }}</div>
            <div class="bkk-metric-footer">
                Perlu verifikasi akuntansi
            </div>
        </div>

        <div class="bkk-metric-card">
            <div class="bkk-metric-top">
                <div class="bkk-metric-header-left">
                    <span class="bkk-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </span>
                    <span class="bkk-metric-label">Sudah Jurnal</span>
                </div>
                <span class="bkk-metric-dots" aria-hidden="true">&bull;&bull;&bull;</span>
            </div>
            <div class="bkk-metric-value">{{ number_format($countPosted, 0, ',', '.') }}</div>
            <div class="bkk-metric-footer">
                Tercatat di buku besar
            </div>
        </div>

        <div class="bkk-metric-card">
            <div class="bkk-metric-top">
                <div class="bkk-metric-header-left">
                    <span class="bkk-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z" />
                        </svg>
                    </span>
                    <span class="bkk-metric-label">Total Pengeluaran</span>
                </div>
                <span class="bkk-metric-dots" aria-hidden="true">&bull;&bull;&bull;</span>
            </div>
            <div class="bkk-metric-value">Rp {{ number_format($totalOperasional, 0, ',', '.') }}</div>
            <div class="bkk-metric-footer">
                Dari {{ $kasBanks->count() }} rekening aktif
            </div>
        </div>
    </div>

    <div class="bkk-main-card">
        <div class="bkk-control-bar">
            <div class="bkk-tabs-row">
                <div class="bkk-status-pills" role="tablist" aria-label="Filter status transaksi kas keluar">
                    <a href="{{ request()->fullUrlWithQuery(['status_cd' => null, 'page' => 1]) }}"
                       class="bkk-status-tab {{ $activeStatus === '' ? 'active' : '' }}"
                       data-bkk-status-tab=""
                       role="tab"
                       aria-selected="{{ $activeStatus === '' ? 'true' : 'false' }}">
                        <span>Semua</span>
                        <span class="badge-count" data-bkk-tab-count="all">{{ $statusCounts['all'] ?? $countOperasional }}</span>
                    </a>
                    <a href="{{ request()->fullUrlWithQuery(['status_cd' => 'DRAFT', 'page' => 1]) }}"
                       class="bkk-status-tab {{ $activeStatus === 'DRAFT' ? 'active' : '' }}"
                       data-bkk-status-tab="DRAFT"
                       role="tab"
                       aria-selected="{{ $activeStatus === 'DRAFT' ? 'true' : 'false' }}">
                        <span>Menunggu Jurnal</span>
                        <span class="badge-count" data-bkk-tab-count="draft">{{ $statusCounts['draft'] ?? $countDraft }}</span>
                    </a>
                    <a href="{{ request()->fullUrlWithQuery(['status_cd' => 'POSTED', 'page' => 1]) }}"
                       class="bkk-status-tab {{ $activeStatus === 'POSTED' ? 'active' : '' }}"
                       data-bkk-status-tab="POSTED"
                       role="tab"
                       aria-selected="{{ $activeStatus === 'POSTED' ? 'true' : 'false' }}">
                        <span>Sudah Jurnal</span>
                        <span class="badge-count" data-bkk-tab-count="posted">{{ $statusCounts['posted'] ?? $countPosted }}</span>
                    </a>
                    <a href="{{ request()->fullUrlWithQuery(['status_cd' => 'VOID', 'page' => 1]) }}"
                       class="bkk-status-tab {{ $activeStatus === 'VOID' ? 'active' : '' }}"
                       data-bkk-status-tab="VOID"
                       role="tab"
                       aria-selected="{{ $activeStatus === 'VOID' ? 'true' : 'false' }}">
                        <span>Dibatalkan</span>
                        <span class="badge-count" data-bkk-tab-count="void">{{ $statusCounts['void'] ?? ($countVoid ?? 0) }}</span>
                    </a>
                </div>

                <div class="bkk-tabs-meta">
                    <span id="bkkLiveLoadingText" class="bkk-live-loading is-hidden" role="status" aria-live="polite">
                        Memuat data...
                    </span>
                    <div class="bkk-total-badge">
                        Total BKK: <strong id="bkkTotalBadgeCount">{{ number_format($operasionalList->total(), 0, ',', '.') }}</strong> voucher
                    </div>
                </div>
            </div>

            <form id="formBkkFilter" action="{{ route('keuangan.kas_keluar.index') }}" method="GET" class="bkk-filter-form">
                <input type="hidden" id="inputFilterStatusCd" name="status_cd" value="{{ $activeStatus }}">
                <input type="hidden" id="bkkFilterPerPage" name="per_page" value="{{ $activePerPage }}">

                <div class="bkk-search-wrapper">
                    <span class="bkk-search-icon" aria-hidden="true">
                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                    </span>
                    <label for="bkkSearchInput" class="sr-only">Cari nomor BKK, nama penerima, PIC, atau referensi</label>
                    <input id="bkkSearchInput"
                           type="text"
                           name="search"
                           value="{{ $filters['search'] ?? '' }}"
                           placeholder="Cari No. BKK, penerima, PIC..."
                           autocomplete="off"
                           class="bkk-search-input">
                </div>

                <div class="bkk-date-range-group">
                    <label for="bkkFilterTglMulai" class="sr-only">Tanggal Keluar Dari</label>
                    <input id="bkkFilterTglMulai"
                           type="date"
                           name="tgl_mulai"
                           value="{{ $filters['tgl_mulai'] ?? '' }}"
                           class="bkk-date-input"
                           title="Tanggal Keluar Dari">
                    <span class="bkk-date-sep" aria-hidden="true">s/d</span>
                    <label for="bkkFilterTglSelesai" class="sr-only">Tanggal Keluar Sampai</label>
                    <input id="bkkFilterTglSelesai"
                           type="date"
                           name="tgl_selesai"
                           value="{{ $filters['tgl_selesai'] ?? '' }}"
                           class="bkk-date-input"
                           title="Tanggal Keluar Sampai">
                </div>

                <label for="bkkFilterKategori" class="sr-only">Kategori Pengeluaran</label>
                <select id="bkkFilterKategori" name="kategori" class="bkk-select-control bkk-select-kategori">
                    <option value="">Semua Kategori</option>
                    @if (isset($kategoriMasterList) && $kategoriMasterList->count() > 0)
                        @foreach ($kategoriMasterList as $km)
                            <option value="{{ $km->kode_kategori }}" {{ ($filters['kategori'] ?? '') === $km->kode_kategori ? 'selected' : '' }}>
                                {{ $km->nama_kategori }}
                            </option>
                        @endforeach
                    @else
                        @foreach ($kategoriList as $katKey => $katLabel)
                            <option value="{{ $katKey }}" {{ ($filters['kategori'] ?? '') === $katKey ? 'selected' : '' }}>
                                {{ $katLabel }}
                            </option>
                        @endforeach
                    @endif
                </select>

                <label for="bkkFilterKasBank" class="sr-only">Rekening Kas atau Bank</label>
                <select id="bkkFilterKasBank" name="kas_bank_id" class="bkk-select-control bkk-select-kasbank">
                    <option value="">Semua Kas &amp; Bank</option>
                    @foreach ($kasBanks as $kb)
                        <option value="{{ $kb->kas_bank_id }}" {{ (string) ($filters['kas_bank_id'] ?? '') === (string) $kb->kas_bank_id ? 'selected' : '' }}>
                            {{ $kb->nama_akun }}
                        </option>
                    @endforeach
                </select>

                <a href="{{ route('keuangan.kas_keluar.index') }}"
                   id="bkkResetFilterBtn"
                   data-bkk-reset="true"
                   class="btn-bkk-reset {{ $hasActiveBkkFilter ? '' : 'is-hidden' }}">Reset</a>
            </form>
        </div>

        <div id="bkkLiveFilterError" class="bkk-live-error is-hidden" role="alert">
            <span id="bkkLiveFilterErrorText">Gagal memuat daftar Kas Keluar. Periksa koneksi jaringan lalu coba lagi.</span>
            <button type="button" id="bkkLiveFilterRetry" class="btn-bkk-retry">Coba Lagi</button>
        </div>

        <div id="bkkTableWrapper" class="bkk-table-region">
            @include('keuangan.kas_keluar.partials.table-content')
        </div>
    </div>

</div>

@include('keuangan.kas_keluar.partials.modal-void-kas-keluar')

@endsection

@push('scripts')
    <script>
        window.appConfig = {
            baseUrl: @json(url(''))
        };
    </script>
    <script src="{{ asset('js/keuangan/kas_keluar/kas-keluar-index.js') }}?v={{ file_exists(public_path('js/keuangan/kas_keluar/kas-keluar-index.js')) ? filemtime(public_path('js/keuangan/kas_keluar/kas-keluar-index.js')) : time() }}"></script>
@endpush

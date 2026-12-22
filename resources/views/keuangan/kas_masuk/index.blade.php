@extends('layouts.app')

@section('title', 'Bukti Kas Masuk (BKM) - ERP PT Mirasa')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/keuangan/kas_masuk/kas-masuk-index.css') }}?v={{ file_exists(public_path('css/keuangan/kas_masuk/kas-masuk-index.css')) ? filemtime(public_path('css/keuangan/kas_masuk/kas-masuk-index.css')) : time() }}">
@endpush

@section('content')
@php
    $activeStatus = strtoupper((string) ($filters['status'] ?? 'ALL'));
    $activePerPage = $perPage ?? ($filters['per_page'] ?? 15);
    $hasActiveBkmFilter = $hasActiveBkmFilter ?? (
        trim((string) ($filters['search'] ?? '')) !== ''
        || $activeStatus !== 'ALL'
        || !empty($filters['kategori'])
        || !empty($filters['kas_bank_id'])
        || !empty($filters['metode_terima'])
        || !empty($filters['tgl_mulai'])
        || !empty($filters['tgl_selesai'])
    );
@endphp

<div class="bkm-page-wrapper">

    <div class="bkm-top-header">
        <div>
            <div class="bkm-header-kicker">Keuangan &amp; Kasir</div>
            <h1 class="bkm-header-title">Bukti Kas Masuk (BKM)</h1>
            <p class="bkm-header-subtitle">
                Kelola dokumen penerimaan uang kas dan bank operasional pabrik beserta verifikasi jurnal akuntansi.
            </p>
        </div>

        <div class="bkm-header-actions">
            <a href="{{ route('keuangan.kas_bank.index') }}" class="btn-pill-outline">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/>
                </svg>
                <span>Saldo Kas &amp; Bank</span>
            </a>

            @if (Auth::user()?->canCreateKasMasuk() ?? true)
                <a href="{{ route('keuangan.kas_masuk.create') }}" class="btn-pill-dark">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
                    </svg>
                    <span>Input Kas Masuk</span>
                </a>
            @endif
        </div>
    </div>

    @if (session('success'))
        <div class="bkm-alert-banner is-success" role="status">
            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
            </svg>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if (session('error'))
        <div class="bkm-alert-banner is-danger" role="alert">
            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
            </svg>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    @if (isset($errors) && $errors->any())
        <div class="bkm-alert-banner is-danger" role="alert">
            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
            </svg>
            <span>{{ $errors->first() }}</span>
        </div>
    @endif

    <div class="bkm-metrics-grid">
        <div class="bkm-metric-card">
            <div class="bkm-metric-top">
                <div class="bkm-metric-header-left">
                    <span class="bkm-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                        </svg>
                    </span>
                    <span class="bkm-metric-label">Penerimaan Hari Ini</span>
                </div>
                <span class="bkm-metric-dots" aria-hidden="true">&bull;&bull;&bull;</span>
            </div>
            <div class="bkm-metric-value">Rp {{ number_format(round((float) ($kpi['total_hari_ini'] ?? 0)), 0, ',', '.') }}</div>
            <div class="bkm-metric-footer">{{ number_format($kpi['count_hari_ini'] ?? 0, 0, ',', '.') }} transaksi kasir hari ini</div>
        </div>

        <div class="bkm-metric-card">
            <div class="bkm-metric-top">
                <div class="bkm-metric-header-left">
                    <span class="bkm-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </span>
                    <span class="bkm-metric-label">Kas Masuk Bulan Ini</span>
                </div>
                <span class="bkm-metric-dots" aria-hidden="true">&bull;&bull;&bull;</span>
            </div>
            <div class="bkm-metric-value">Rp {{ number_format(round((float) ($kpi['total_bulan_ini'] ?? 0)), 0, ',', '.') }}</div>
            <div class="bkm-metric-footer">{{ number_format($kpi['count_bulan_ini'] ?? 0, 0, ',', '.') }} transaksi aktif bulan ini</div>
        </div>

        <div class="bkm-metric-card">
            <div class="bkm-metric-top">
                <div class="bkm-metric-header-left">
                    <span class="bkm-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </span>
                    <span class="bkm-metric-label">Menunggu Verifikasi</span>
                </div>
                <span class="bkm-metric-dots" aria-hidden="true">&bull;&bull;&bull;</span>
            </div>
            <div class="bkm-metric-value">{{ number_format($kpi['count_draft'] ?? 0, 0, ',', '.') }}</div>
            <div class="bkm-metric-footer">Rp {{ number_format(round((float) ($kpi['total_draft'] ?? 0)), 0, ',', '.') }} antrean draft akuntansi</div>
        </div>

        <div class="bkm-metric-card">
            <div class="bkm-metric-top">
                <div class="bkm-metric-header-left">
                    <span class="bkm-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </span>
                    <span class="bkm-metric-label">Terverifikasi (POSTED)</span>
                </div>
                <span class="bkm-metric-dots" aria-hidden="true">&bull;&bull;&bull;</span>
            </div>
            <div class="bkm-metric-value">{{ number_format($kpi['count_posted'] ?? 0, 0, ',', '.') }}</div>
            <div class="bkm-metric-footer">{{ number_format($kpi['total_rekening_aktif'] ?? 0, 0, ',', '.') }} rekening kas/bank aktif</div>
        </div>
    </div>

    <div class="bkm-main-card">
        <div class="bkm-control-bar">
            <div class="bkm-tabs-row">
                <div class="bkm-status-pills" role="tablist" aria-label="Filter status transaksi BKM">
                    <a href="{{ request()->fullUrlWithQuery(['status' => 'ALL', 'page' => 1]) }}"
                       class="bkm-status-tab {{ $activeStatus === 'ALL' ? 'active' : '' }}"
                       data-bkm-status-tab="ALL"
                       role="tab"
                       aria-selected="{{ $activeStatus === 'ALL' ? 'true' : 'false' }}">
                        <span>Semua</span>
                        <span class="badge-count" data-bkm-tab-count="all">{{ $statusCounts['all'] ?? 0 }}</span>
                    </a>
                    <a href="{{ request()->fullUrlWithQuery(['status' => 'DRAFT', 'page' => 1]) }}"
                       class="bkm-status-tab {{ $activeStatus === 'DRAFT' ? 'active' : '' }}"
                       data-bkm-status-tab="DRAFT"
                       role="tab"
                       aria-selected="{{ $activeStatus === 'DRAFT' ? 'true' : 'false' }}">
                        <span>Menunggu Verifikasi</span>
                        <span class="badge-count" data-bkm-tab-count="draft">{{ $statusCounts['draft'] ?? 0 }}</span>
                    </a>
                    <a href="{{ request()->fullUrlWithQuery(['status' => 'POSTED', 'page' => 1]) }}"
                       class="bkm-status-tab {{ $activeStatus === 'POSTED' ? 'active' : '' }}"
                       data-bkm-status-tab="POSTED"
                       role="tab"
                       aria-selected="{{ $activeStatus === 'POSTED' ? 'true' : 'false' }}">
                        <span>Terverifikasi</span>
                        <span class="badge-count" data-bkm-tab-count="posted">{{ $statusCounts['posted'] ?? 0 }}</span>
                    </a>
                    <a href="{{ request()->fullUrlWithQuery(['status' => 'VOID', 'page' => 1]) }}"
                       class="bkm-status-tab {{ $activeStatus === 'VOID' ? 'active' : '' }}"
                       data-bkm-status-tab="VOID"
                       role="tab"
                       aria-selected="{{ $activeStatus === 'VOID' ? 'true' : 'false' }}">
                        <span>Dibatalkan</span>
                        <span class="badge-count" data-bkm-tab-count="void">{{ $statusCounts['void'] ?? 0 }}</span>
                    </a>
                </div>

                <div class="bkm-tabs-meta">
                    <span id="bkmLiveLoadingText" class="bkm-live-loading is-hidden" role="status" aria-live="polite">
                        Memuat data...
                    </span>
                    <div class="bkm-total-badge">
                        Total BKM: <strong id="bkmTotalBadgeCount">{{ number_format($bkmList->total(), 0, ',', '.') }}</strong> dokumen
                    </div>
                </div>
            </div>

            <form method="GET" action="{{ route('keuangan.kas_masuk.index') }}" class="bkm-filter-form" id="bkmFilterForm">
                <input type="hidden" id="bkmFilterStatus" name="status" value="{{ $activeStatus }}">
                <input type="hidden" id="bkmFilterPerPage" name="per_page" value="{{ $activePerPage }}">

                <div class="bkm-search-wrapper">
                    <span class="bkm-search-icon" aria-hidden="true">
                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                    </span>
                    <label for="bkmSearchInput" class="sr-only">Cari nomor BKM, penyetor, referensi, atau uraian</label>
                    <input id="bkmSearchInput"
                           type="text"
                           name="search"
                           value="{{ $filters['search'] ?? '' }}"
                           class="bkm-search-input"
                           autocomplete="off"
                           placeholder="Cari No. BKM, penyetor, referensi...">
                </div>

                <div class="bkm-date-range-group">
                    <label for="bkmFilterTglMulai" class="sr-only">Tanggal Terima Dari</label>
                    <input id="bkmFilterTglMulai"
                           type="date"
                           name="tgl_mulai"
                           value="{{ $filters['tgl_mulai'] ?? '' }}"
                           title="Tanggal Terima Dari"
                           class="bkm-date-input">
                    <span class="bkm-date-sep" aria-hidden="true">s/d</span>
                    <label for="bkmFilterTglSelesai" class="sr-only">Tanggal Terima Sampai</label>
                    <input id="bkmFilterTglSelesai"
                           type="date"
                           name="tgl_selesai"
                           value="{{ $filters['tgl_selesai'] ?? '' }}"
                           title="Tanggal Terima Sampai"
                           class="bkm-date-input">
                </div>

                <label for="bkmFilterKategori" class="sr-only">Kategori Penerimaan</label>
                <select id="bkmFilterKategori" name="kategori" class="bkm-select-control bkm-select-kategori">
                    <option value="">Semua Kategori</option>
                    @foreach ($kategoriPenerimaanList ?? [] as $kat)
                        <option value="{{ $kat->kode_kategori }}" {{ ($filters['kategori'] ?? '') === $kat->kode_kategori ? 'selected' : '' }}>
                            {{ $kat->nama_kategori }}
                        </option>
                    @endforeach
                </select>

                <label for="bkmFilterKasBank" class="sr-only">Rekening Kas atau Bank</label>
                <select id="bkmFilterKasBank" name="kas_bank_id" class="bkm-select-control bkm-select-kasbank">
                    <option value="">Semua Kas &amp; Bank</option>
                    @foreach ($kasBanks ?? [] as $kb)
                        <option value="{{ $kb->kas_bank_id }}" {{ (string) ($filters['kas_bank_id'] ?? '') === (string) $kb->kas_bank_id ? 'selected' : '' }}>
                            {{ $kb->nama_akun }} ({{ $kb->tipe_akun }})
                        </option>
                    @endforeach
                </select>

                <label for="bkmFilterMetode" class="sr-only">Metode Penerimaan</label>
                <select id="bkmFilterMetode" name="metode_terima" class="bkm-select-control bkm-select-metode">
                    <option value="">Semua Metode</option>
                    <option value="TRANSFER" {{ ($filters['metode_terima'] ?? '') === 'TRANSFER' ? 'selected' : '' }}>Transfer Bank</option>
                    <option value="CASH" {{ ($filters['metode_terima'] ?? '') === 'CASH' ? 'selected' : '' }}>Tunai / Cash</option>
                    <option value="GIRO_CEK" {{ ($filters['metode_terima'] ?? '') === 'GIRO_CEK' ? 'selected' : '' }}>Cek / Giro</option>
                    <option value="EDC_QRIS" {{ ($filters['metode_terima'] ?? '') === 'EDC_QRIS' ? 'selected' : '' }}>QRIS / EDC</option>
                </select>

                <a href="{{ route('keuangan.kas_masuk.index') }}"
                   id="bkmResetFilterBtn"
                   data-bkm-reset="true"
                   class="btn-bkm-reset {{ $hasActiveBkmFilter ? '' : 'is-hidden' }}">Reset</a>
            </form>
        </div>

        <div id="bkmLiveFilterError" class="bkm-live-error is-hidden" role="alert">
            <span id="bkmLiveFilterErrorText">Gagal memuat daftar BKM. Periksa koneksi jaringan lalu coba lagi.</span>
            <button type="button" id="bkmLiveFilterRetry" class="btn-bkm-retry">Coba Lagi</button>
        </div>

        <div id="bkmTableWrapper" class="bkm-table-region">
            @include('keuangan.kas_masuk.partials.table-content')
        </div>
    </div>

</div>

@include('keuangan.kas_masuk.partials.modal-detail-bkm')
@include('keuangan.kas_masuk.partials.modal-void-bkm')

@endsection

@push('scripts')
    <script>
        window.bkmConfig = {
            baseUrl: @json(url('keuangan/kas-masuk'))
        };
    </script>
    <script src="{{ asset('js/keuangan/kas_masuk/kas-masuk-index.js') }}?v={{ file_exists(public_path('js/keuangan/kas_masuk/kas-masuk-index.js')) ? filemtime(public_path('js/keuangan/kas_masuk/kas-masuk-index.js')) : time() }}"></script>
@endpush

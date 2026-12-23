@extends('layouts.app')

@section('title', 'Master Kas & Rekening Bank - PT Mirasa Food Industry')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/keuangan/kas_bank/kas-bank-index.css') }}?v={{ file_exists(public_path('css/keuangan/kas_bank/kas-bank-index.css')) ? filemtime(public_path('css/keuangan/kas_bank/kas-bank-index.css')) : time() }}">
@endpush

@section('content')
<div class="kb-page-container">
    <div class="kb-top-header">
        <div class="kb-title-group">
            <div class="kb-kicker">KEUANGAN &bull; PERBENDAHARAAN</div>
            <h1>Master Kas &amp; Rekening Bank</h1>
            <p class="kb-subtitle">
                Kelola rekening bank, kas tunai operasional, pemetaan akun COA akuntansi, transfer internal, dan penyesuaian saldo.
            </p>
        </div>

        <div class="kb-header-actions">
            <a href="{{ route('keuangan.kas_bank.rekening_koran') }}" class="btn-pill-outline">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
                <span>Rekening Koran</span>
            </a>

            <a href="{{ route('keuangan.kas_bank.mutasi') }}" class="btn-pill-outline">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/>
                </svg>
                <span>Buku Mutasi</span>
            </a>

            @if (Auth::user()->canManageKasBank())
                <button type="button" class="btn-pill-outline" onclick="openTransferModal(null, this)">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/>
                    </svg>
                    <span>Transfer Dana</span>
                </button>

                <button type="button" class="btn-pill-dark" onclick="openCreateModal(this)">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
                    </svg>
                    <span>Tambah Rekening</span>
                </button>
            @endif
        </div>
    </div>

    @if (session('success'))
        <div class="kb-alert kb-alert-success" role="status">
            <div class="kb-alert-icon" aria-hidden="true">
                <svg width="17" height="17" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                </svg>
            </div>
            <div class="kb-alert-content">
                <strong>Berhasil:</strong> {{ session('success') }}
            </div>
            <button type="button" class="kb-alert-close" onclick="this.parentElement.remove()" aria-label="Tutup pemberitahuan">&times;</button>
        </div>
    @endif

    @if (session('info'))
        <div class="kb-alert kb-alert-info" role="status">
            <div class="kb-alert-icon" aria-hidden="true">
                <svg width="17" height="17" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>
            <div class="kb-alert-content">
                <strong>Informasi:</strong> {{ session('info') }}
            </div>
            <button type="button" class="kb-alert-close" onclick="this.parentElement.remove()" aria-label="Tutup pemberitahuan">&times;</button>
        </div>
    @endif

    @if (session('error'))
        <div class="kb-alert kb-alert-danger" role="alert">
            <div class="kb-alert-icon" aria-hidden="true">
                <svg width="17" height="17" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </div>
            <div class="kb-alert-content">
                <strong>Gagal:</strong> {{ session('error') }}
            </div>
            <button type="button" class="kb-alert-close" onclick="this.parentElement.remove()" aria-label="Tutup pemberitahuan">&times;</button>
        </div>
    @endif

    @if (isset($errors) && $errors->any())
        <div class="kb-alert kb-alert-warning" role="alert">
            <div class="kb-alert-icon" aria-hidden="true">
                <svg width="17" height="17" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                </svg>
            </div>
            <div class="kb-alert-content">
                <strong>Periksa kembali input berikut:</strong>
                <ul class="kb-error-list">
                    @foreach ($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
            <button type="button" class="kb-alert-close" onclick="this.parentElement.remove()" aria-label="Tutup pemberitahuan">&times;</button>
        </div>
    @endif

    <div id="jsAlertContainer" aria-live="polite"></div>

    <div class="kb-metrics-grid">
        <div class="kb-metric-card">
            <div class="kb-metric-header">
                <div class="kb-metric-title">
                    <svg class="kb-metric-icon" width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <span>Total Likuiditas</span>
                </div>
                <span class="kb-metric-dots" aria-hidden="true"><span></span><span></span><span></span></span>
            </div>
            <div class="kb-metric-value">Rp {{ number_format(round($totalSaldo), 0, ',', '.') }}</div>
            <div class="kb-metric-footer">
                <span class="kb-dot kb-dot-emerald" aria-hidden="true"></span>
                <span>{{ $totalAkun }} rekening aktif ({{ $coaMappedCount }} terhubung COA)</span>
            </div>
        </div>

        <div class="kb-metric-card">
            <div class="kb-metric-header">
                <div class="kb-metric-title">
                    <svg class="kb-metric-icon" width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                    </svg>
                    <span>Saldo Rekening Bank</span>
                </div>
                <span class="kb-metric-dots" aria-hidden="true"><span></span><span></span><span></span></span>
            </div>
            <div class="kb-metric-value">Rp {{ number_format(round($totalBank), 0, ',', '.') }}</div>
            <div class="kb-metric-footer">
                <span class="kb-dot kb-dot-sky" aria-hidden="true"></span>
                <span>{{ $countBank }} rekening giro &amp; tabungan</span>
            </div>
        </div>

        <div class="kb-metric-card">
            <div class="kb-metric-header">
                <div class="kb-metric-title">
                    <svg class="kb-metric-icon" width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/>
                    </svg>
                    <span>Saldo Kas Tunai</span>
                </div>
                <span class="kb-metric-dots" aria-hidden="true"><span></span><span></span><span></span></span>
            </div>
            <div class="kb-metric-value">Rp {{ number_format(round($totalKas), 0, ',', '.') }}</div>
            <div class="kb-metric-footer">
                <span class="kb-dot kb-dot-amber" aria-hidden="true"></span>
                <span>{{ $countKas }} akun brankas &amp; kas kecil</span>
            </div>
        </div>

        <div class="kb-metric-card">
            <div class="kb-metric-header">
                <div class="kb-metric-title">
                    <svg class="kb-metric-icon" width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/>
                    </svg>
                    <span>Mutasi Hari Ini</span>
                </div>
                <span class="kb-metric-dots" aria-hidden="true"><span></span><span></span><span></span></span>
            </div>
            <div class="kb-metric-value">{{ number_format($mutasiHariIni) }}</div>
            <div class="kb-metric-footer">
                <span class="kb-dot kb-dot-slate" aria-hidden="true"></span>
                <span>Transaksi tercatat {{ date('d M Y') }}</span>
            </div>
        </div>
    </div>

    <div class="kb-main-card">
        <div class="kb-control-bar">
            <div class="kb-status-pills" role="tablist" aria-label="Filter tipe rekening">
                <a href="{{ route('keuangan.kas_bank.index', array_filter(['search' => $filters['search'] ?: null])) }}"
                   role="tab"
                   aria-selected="{{ $filters['tipe_akun'] === 'ALL' ? 'true' : 'false' }}"
                   class="kb-pill-tab {{ $filters['tipe_akun'] === 'ALL' ? 'active' : '' }}">
                    <span>Semua</span>
                    <span class="kb-badge-count">{{ $totalAkun }}</span>
                </a>
                <a href="{{ route('keuangan.kas_bank.index', array_filter(['tipe_akun' => 'BANK', 'search' => $filters['search'] ?: null])) }}"
                   role="tab"
                   aria-selected="{{ $filters['tipe_akun'] === 'BANK' ? 'true' : 'false' }}"
                   class="kb-pill-tab {{ $filters['tipe_akun'] === 'BANK' ? 'active' : '' }}">
                    <span>Rekening Bank</span>
                    <span class="kb-badge-count">{{ $countBank }}</span>
                </a>
                <a href="{{ route('keuangan.kas_bank.index', array_filter(['tipe_akun' => 'KAS', 'search' => $filters['search'] ?: null])) }}"
                   role="tab"
                   aria-selected="{{ $filters['tipe_akun'] === 'KAS' ? 'true' : 'false' }}"
                   class="kb-pill-tab {{ $filters['tipe_akun'] === 'KAS' ? 'active' : '' }}">
                    <span>Kas Tunai</span>
                    <span class="kb-badge-count">{{ $countKas }}</span>
                </a>
            </div>

            <form method="GET" action="{{ route('keuangan.kas_bank.index') }}" class="kb-filter-form">
                @if ($filters['tipe_akun'] !== 'ALL')
                    <input type="hidden" name="tipe_akun" value="{{ $filters['tipe_akun'] }}">
                @endif

                <div class="kb-search-wrap">
                    <label for="filterKasBankSearch" class="sr-only">Cari rekening kas atau bank</label>
                    <svg class="kb-search-icon" width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                    <input id="filterKasBankSearch"
                           type="text"
                           name="search"
                           value="{{ $filters['search'] }}"
                           class="kb-search-input"
                           placeholder="Cari kode, nama rekening, bank, nomor rekening, atau COA..."
                           autocomplete="off">
                </div>

                <button type="submit" class="btn-kb-filter">Cari</button>

                @if ($filters['search'] !== '' || $filters['tipe_akun'] !== 'ALL')
                    <a href="{{ route('keuangan.kas_bank.index') }}" class="btn-kb-reset">Reset</a>
                @endif

                <div class="kb-total-badge">
                    Total: <strong>{{ $kasBanks->count() }}</strong> Rekening
                </div>
            </form>
        </div>

        <div class="kb-table-wrap">
            <table class="kb-table">
                <thead>
                    <tr>
                        <th class="col-no text-center">No</th>
                        <th class="col-kode">Kode Akun</th>
                        <th class="col-nama">Nama Rekening &amp; Info</th>
                        <th class="col-tipe">Tipe</th>
                        <th class="col-coa">Akun COA Akuntansi</th>
                        <th class="col-amount text-right">Saldo Awal</th>
                        <th class="col-amount text-right">Saldo Berjalan</th>
                        <th class="col-aksi text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @php
                        $canManage = Auth::user()->canManageKasBank();
                    @endphp
                    @forelse ($kasBanks as $index => $item)
                        @php
                            $menuId = 'menu-action-kb-' . $item->kas_bank_id;
                        @endphp
                        <tr>
                            <td class="text-center cell-index font-mono">{{ $index + 1 }}</td>
                            <td>
                                <span class="kb-code-badge">{{ $item->kode_akun }}</span>
                            </td>
                            <td>
                                <div class="kb-acc-title">{{ $item->nama_akun }}</div>
                                <div class="kb-acc-meta">
                                    @if ($item->tipe_akun === 'BANK')
                                        <span>{{ $item->bank_nama ?: 'Bank' }}</span>
                                        @if ($item->nomor_rekening)
                                            <span aria-hidden="true">&bull;</span>
                                            <span class="font-mono">{{ $item->nomor_rekening }}</span>
                                        @endif
                                    @else
                                        <span>Kas Tunai Operasional</span>
                                    @endif
                                    @if ($item->atas_nama)
                                        <span aria-hidden="true">&bull;</span>
                                        <span>a.n. {{ $item->atas_nama }}</span>
                                    @endif
                                </div>
                            </td>
                            <td>
                                @if ($item->tipe_akun === 'KAS')
                                    <span class="kb-type-badge kb-type-kas">
                                        <span class="kb-badge-dot" aria-hidden="true"></span>
                                        <span>Kas Tunai</span>
                                    </span>
                                @else
                                    <span class="kb-type-badge kb-type-bank">
                                        <span class="kb-badge-dot" aria-hidden="true"></span>
                                        <span>Rekening Bank</span>
                                    </span>
                                @endif
                            </td>
                            <td>
                                @if ($item->coa)
                                    <div class="kb-coa-badge">
                                        <span class="kb-coa-code">[{{ $item->coa->kode_akun }}]</span>
                                        <span class="kb-coa-name">{{ $item->coa->nama_akun }}</span>
                                    </div>
                                @else
                                    <div class="kb-coa-fallback">
                                        <span class="kb-coa-unmapped">Belum dipetakan</span>
                                        <span class="kb-coa-auto-tag">Auto: {{ $item->getCoaKodeAkun() }}</span>
                                    </div>
                                @endif
                            </td>
                            <td class="text-right cell-money-muted font-mono">
                                Rp {{ number_format(round($item->saldo_awal), 0, ',', '.') }}
                            </td>
                            <td class="text-right cell-money-primary font-mono">
                                Rp {{ number_format(round($item->saldo_berjalan), 0, ',', '.') }}
                            </td>
                            <td class="text-center">
                                <div class="action-dropdown-wrapper">
                                    <button type="button"
                                            class="btn-action-trigger"
                                            aria-haspopup="menu"
                                            aria-expanded="false"
                                            aria-controls="{{ $menuId }}"
                                            onclick="toggleSmartActionDropdown(this, event, '{{ $menuId }}')">
                                        <span>Aksi</span>
                                        <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                                        </svg>
                                    </button>

                                    <div id="{{ $menuId }}" class="action-dropdown-menu" role="menu">
                                        <button type="button"
                                                class="action-dropdown-item"
                                                role="menuitem"
                                                onclick="openDetailModal({{ $item->kas_bank_id }}, this)">
                                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                            </svg>
                                            <span>Lihat Detail</span>
                                        </button>

                                        <a href="{{ route('keuangan.kas_bank.rekening_koran', ['kas_bank_id' => $item->kas_bank_id]) }}"
                                           class="action-dropdown-item"
                                           role="menuitem">
                                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                            </svg>
                                            <span>Rekening Koran</span>
                                        </a>

                                        <a href="{{ route('keuangan.kas_bank.mutasi', ['kas_bank_id' => $item->kas_bank_id]) }}"
                                           class="action-dropdown-item"
                                           role="menuitem">
                                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                                            </svg>
                                            <span>Buku Mutasi</span>
                                        </a>

                                        @if ($canManage)
                                            <div class="action-dropdown-divider" role="separator"></div>

                                            <button type="button"
                                                    class="action-dropdown-item"
                                                    role="menuitem"
                                                    onclick="openEditModal({{ $item->kas_bank_id }}, this)">
                                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                                </svg>
                                                <span>Edit Rekening</span>
                                            </button>

                                            <button type="button"
                                                    class="action-dropdown-item"
                                                    role="menuitem"
                                                    onclick="openPenyesuaianModal({{ $item->kas_bank_id }}, this)">
                                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                                                </svg>
                                                <span>Penyesuaian Saldo</span>
                                            </button>

                                            <button type="button"
                                                    class="action-dropdown-item"
                                                    role="menuitem"
                                                    onclick="openTransferModal({{ $item->kas_bank_id }}, this)">
                                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/>
                                                </svg>
                                                <span>Transfer dari Akun Ini</span>
                                            </button>

                                            <div class="action-dropdown-divider" role="separator"></div>

                                            <button type="button"
                                                    class="action-dropdown-item danger-item"
                                                    role="menuitem"
                                                    onclick="openDeleteModal({{ $item->kas_bank_id }}, {{ Js::from($item->kode_akun) }}, {{ Js::from($item->nama_akun) }}, this)">
                                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                                </svg>
                                                <span>Hapus / Nonaktifkan</span>
                                            </button>
                                        @endif
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8">
                                <div class="kb-empty-state">
                                    <svg class="kb-empty-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/>
                                    </svg>
                                    @if ($filters['search'] !== '' || $filters['tipe_akun'] !== 'ALL')
                                        <div class="kb-empty-title">Rekening Tidak Ditemukan</div>
                                        <p class="kb-empty-text">
                                            Tidak ada rekening kas atau bank yang cocok dengan pencarian atau filter tipe saat ini.
                                        </p>
                                        <div class="kb-empty-action">
                                            <a href="{{ route('keuangan.kas_bank.index') }}" class="btn-kb-filter">Reset Filter</a>
                                        </div>
                                    @else
                                        <div class="kb-empty-title">Belum Ada Rekening Kas &amp; Bank</div>
                                        <p class="kb-empty-text">
                                            Tambahkan rekening bank atau akun kas tunai serta hubungkan ke akun COA agar jurnal BKM dan BKK tercatat otomatis.
                                        </p>
                                        @if ($canManage)
                                            <div class="kb-empty-action">
                                                <button type="button" class="btn-pill-dark" onclick="openCreateModal(this)">
                                                    Tambah Rekening Pertama
                                                </button>
                                            </div>
                                        @endif
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

@include('keuangan.kas_bank.partials.modal-create')
@include('keuangan.kas_bank.partials.modal-edit')
@include('keuangan.kas_bank.partials.modal-detail')
@include('keuangan.kas_bank.partials.modal-transfer')
@include('keuangan.kas_bank.partials.modal-penyesuaian')
@include('keuangan.kas_bank.partials.modal-delete')
@endsection

@push('scripts')
    @php
        $coaOptionsForJs = $coaList->map(function ($c) {
            return [
                'coa_id'        => (int) $c->coa_id,
                'kode_akun'     => (string) $c->kode_akun,
                'nama_akun'     => (string) $c->nama_akun,
                'kategori_akun' => (string) ($c->kategori_akun ?? ''),
                'sub_kategori'  => (string) ($c->sub_kategori ?? ''),
                'is_kas_bank'   => (bool) ($c->is_kas_bank || str_starts_with((string) $c->kode_akun, '110') || str_starts_with((string) $c->kode_akun, '111')),
            ];
        })->values();
    @endphp
    <script>
        window.appConfig = {
            baseUrl: @json(url('keuangan/kas-bank')),
            rekeningKoranUrl: @json(route('keuangan.kas_bank.rekening_koran')),
            mutasiUrl: @json(route('keuangan.kas_bank.mutasi')),
            canManage: @json((bool) Auth::user()->canManageKasBank()),
            coaList: @json($coaOptionsForJs),
            accountsById: @json($accountsDetailMap),
            oldCreateCoaId: @json(old('coa_id'))
        };
    </script>
    <script src="{{ asset('js/keuangan/kas_bank/kas-bank-index.js') }}?v={{ file_exists(public_path('js/keuangan/kas_bank/kas-bank-index.js')) ? filemtime(public_path('js/keuangan/kas_bank/kas-bank-index.js')) : time() }}"></script>
@endpush

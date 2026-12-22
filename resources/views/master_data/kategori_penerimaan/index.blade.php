@extends('layouts.app')

@section('title', 'Master Kategori Kas Masuk - ERP Mirasa')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/master/kategori_penerimaan/kategori-penerimaan.css') }}?v={{ file_exists(public_path('css/master/kategori_penerimaan/kategori-penerimaan.css')) ? filemtime(public_path('css/master/kategori_penerimaan/kategori-penerimaan.css')) : time() }}">
@endpush

@section('content')
<div class="kategori-page-container">
    <nav class="breadcrumb-nav" aria-label="Breadcrumb">
        <a href="{{ url('/') }}">Beranda</a>
        <span class="breadcrumb-separator" aria-hidden="true">/</span>
        <a href="{{ route('master.barang.index') }}">Master &amp; Sistem</a>
        <span class="breadcrumb-separator" aria-hidden="true">/</span>
        <span class="breadcrumb-current">Kategori Kas Masuk</span>
    </nav>

    <div class="page-header-wrapper">
        <div>
            <h1 class="page-title">Master Kategori Kas Masuk</h1>
            <p class="page-description">
                Klasifikasi sumber penerimaan kas dan pemetaan akun COA kredit default untuk Bukti Kas Masuk (BKM).
            </p>
        </div>
        <div>
            @if(Auth::user()->canCreateMasterKategoriPenerimaan())
                <button type="button" class="btn-primary-dark" onclick="openModal('modalCreateKategori', this)">
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 4v16m8-8H4" />
                    </svg>
                    <span>Tambah Kategori</span>
                </button>
            @endif
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success" role="status">
            <div class="alert-icon" aria-hidden="true">
                <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                </svg>
            </div>
            <div class="alert-content">
                <strong>Berhasil:</strong> {{ session('success') }}
            </div>
            <button type="button" class="alert-close" onclick="this.parentElement.remove()" aria-label="Tutup pemberitahuan">&times;</button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger" role="alert">
            <div class="alert-icon" aria-hidden="true">
                <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </div>
            <div class="alert-content">
                <strong>Gagal:</strong> {{ session('error') }}
            </div>
            <button type="button" class="alert-close" onclick="this.parentElement.remove()" aria-label="Tutup pemberitahuan">&times;</button>
        </div>
    @endif

    @if(isset($errors) && $errors->any())
        <div class="alert alert-warning" role="alert">
            <div class="alert-icon" aria-hidden="true">
                <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                </svg>
            </div>
            <div class="alert-content">
                <strong>Terdapat kesalahan input:</strong>
                <ul class="error-list">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
            <button type="button" class="alert-close" onclick="this.parentElement.remove()" aria-label="Tutup pemberitahuan">&times;</button>
        </div>
    @endif

    <div id="jsAlertContainer" aria-live="polite"></div>

    <div class="metric-grid">
        <div class="metric-card">
            <div class="metric-info">
                <span class="metric-label">Total Kategori</span>
                <p class="metric-value">{{ $summary['total'] ?? 0 }}</p>
                <span class="metric-sub">Pos penerimaan terdaftar</span>
            </div>
            <div class="metric-icon-wrap icon-neutral" aria-hidden="true">
                <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z" />
                </svg>
            </div>
        </div>

        <div class="metric-card">
            <div class="metric-info">
                <span class="metric-label">Kategori Aktif</span>
                <p class="metric-value">{{ $summary['aktif'] ?? 0 }}</p>
                <span class="metric-sub">Tersedia pada formulir BKM</span>
            </div>
            <div class="metric-icon-wrap icon-emerald" aria-hidden="true">
                <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
        </div>

        <div class="metric-card">
            <div class="metric-info">
                <span class="metric-label">Terhubung ke Akun COA</span>
                <p class="metric-value">{{ $summary['coa_mapped'] ?? 0 }}</p>
                <span class="metric-sub">Otomatisasi jurnal kredit aktif</span>
            </div>
            <div class="metric-icon-wrap icon-neutral" aria-hidden="true">
                <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z" />
                </svg>
            </div>
        </div>
    </div>

    <div class="content-card">
        <div class="filter-toolbar">
            <form action="{{ route('master.kategori_penerimaan.index') }}" method="GET" class="filter-form">
                <div class="search-input-wrapper">
                    <label for="filter_search" class="sr-only">Cari kategori kas masuk</label>
                    <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                    <input type="text"
                        id="filter_search"
                        name="search"
                        class="search-input"
                        placeholder="Cari kode, nama, atau keterangan..."
                        value="{{ request('search') }}"
                        autocomplete="off">
                </div>

                <label for="filter_status" class="sr-only">Filter status kategori</label>
                <select id="filter_status" name="status" class="select-filter">
                    <option value="SEMUA" {{ request('status', 'SEMUA') === 'SEMUA' ? 'selected' : '' }}>Semua Status</option>
                    <option value="AKTIF" {{ request('status') === 'AKTIF' ? 'selected' : '' }}>Aktif</option>
                    <option value="NONAKTIF" {{ request('status') === 'NONAKTIF' ? 'selected' : '' }}>Nonaktif</option>
                </select>

                <button type="submit" class="btn-filter">Cari</button>

                @if(request()->hasAny(['search', 'status']) && (request('search') != '' || request('status', 'SEMUA') != 'SEMUA'))
                    <a href="{{ route('master.kategori_penerimaan.index') }}" class="btn-reset">Reset</a>
                @endif
            </form>

            <span class="toolbar-count">
                Total: <strong>{{ $kategoriList->total() }}</strong> kategori
            </span>
        </div>

        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th class="col-no text-center">No</th>
                        <th class="col-kode">Kode Kategori</th>
                        <th class="col-nama">Nama Kategori</th>
                        <th class="col-coa">Akun Kredit COA Default</th>
                        <th class="col-ket">Keterangan</th>
                        <th class="col-status text-center">Status</th>
                        <th class="col-aksi text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @php
                        $canEdit = Auth::user()->canEditMasterKategoriPenerimaan();
                        $canDelete = Auth::user()->canDeleteMasterKategoriPenerimaan();
                        $hasActions = $canEdit || $canDelete;
                    @endphp
                    @forelse($kategoriList as $index => $item)
                        @php
                            $menuId = 'menuActionKatMasuk_' . $item->kategori_id;
                        @endphp
                        <tr class="{{ $item->active_st ? '' : 'row-inactive' }}">
                            <td class="text-center text-muted font-mono cell-index">
                                {{ $kategoriList->firstItem() + $index }}
                            </td>
                            <td>
                                <span class="badge-code">{{ $item->kode_kategori }}</span>
                            </td>
                            <td>
                                <div class="kategori-name-wrap">
                                    <span class="kategori-name">{{ $item->nama_kategori }}</span>
                                </div>
                            </td>
                            <td>
                                @if($item->coaDefault)
                                    <div class="coa-badge-wrap">
                                        <span class="coa-code">[{{ $item->coaDefault->kode_akun }}]</span>
                                        <span class="coa-name">{{ $item->coaDefault->nama_akun }}</span>
                                    </div>
                                @else
                                    <span class="cell-unmapped">Belum ditentukan</span>
                                @endif
                            </td>
                            <td>
                                <span class="cell-keterangan" title="{{ $item->keterangan ?? '' }}">
                                    {{ $item->keterangan ? Str::limit($item->keterangan, 65) : '-' }}
                                </span>
                            </td>
                            <td class="text-center">
                                @if($item->active_st)
                                    <span class="status-badge status-active">
                                        <span class="status-dot" aria-hidden="true"></span>
                                        <span>Aktif</span>
                                    </span>
                                @else
                                    <span class="status-badge status-inactive">
                                        <span class="status-dot" aria-hidden="true"></span>
                                        <span>Nonaktif</span>
                                    </span>
                                @endif
                            </td>
                            <td class="text-center">
                                @if($hasActions)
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
                                            @if($canEdit)
                                                <button type="button"
                                                    class="action-dropdown-item"
                                                    role="menuitem"
                                                    onclick="openEditKategoriModal('{{ $item->kategori_id }}', this)">
                                                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                                    </svg>
                                                    <span>Edit Kategori</span>
                                                </button>

                                                <button type="button"
                                                    class="action-dropdown-item"
                                                    role="menuitem"
                                                    onclick="submitToggleStatus('{{ $item->kategori_id }}')">
                                                    @if($item->active_st)
                                                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" class="icon-warn" aria-hidden="true">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/>
                                                        </svg>
                                                        <span>Nonaktifkan</span>
                                                    @else
                                                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" class="icon-success" aria-hidden="true">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                                        </svg>
                                                        <span>Aktifkan Kembali</span>
                                                    @endif
                                                </button>
                                            @endif

                                            @if($canEdit && $canDelete)
                                                <div class="dropdown-divider" role="separator"></div>
                                            @endif

                                            @if($canDelete)
                                                <button type="button"
                                                    class="action-dropdown-item danger-item"
                                                    role="menuitem"
                                                    onclick="openDeleteKategoriModal('{{ $item->kategori_id }}', '{{ e($item->kode_kategori) }}', '{{ addslashes($item->nama_kategori) }}', this)">
                                                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                                    </svg>
                                                    <span>Hapus Data</span>
                                                </button>
                                            @endif
                                        </div>
                                    </div>
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7">
                                <div class="empty-state">
                                    <svg class="empty-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4" />
                                    </svg>
                                    @if(request()->hasAny(['search', 'status']) && (request('search') != '' || request('status', 'SEMUA') != 'SEMUA'))
                                        <div class="empty-title">Kategori Tidak Ditemukan</div>
                                        <p class="empty-text">
                                            Tidak ada kategori kas masuk yang cocok dengan pencarian atau filter status saat ini.
                                        </p>
                                        <div class="empty-action">
                                            <a href="{{ route('master.kategori_penerimaan.index') }}" class="btn-filter">Reset Filter</a>
                                        </div>
                                    @else
                                        <div class="empty-title">Belum Ada Kategori Kas Masuk</div>
                                        <p class="empty-text">
                                            Tambahkan kategori penerimaan agar transaksi Bukti Kas Masuk dapat dipetakan ke akun COA secara otomatis.
                                        </p>
                                        @if(Auth::user()->canCreateMasterKategoriPenerimaan())
                                            <div class="empty-action">
                                                <button type="button" class="btn-primary-dark" onclick="openModal('modalCreateKategori', this)">
                                                    Tambah Kategori Pertama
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

        @if($kategoriList->hasPages())
            <div class="table-pagination-footer">
                <div class="pagination-info">
                    Menampilkan {{ $kategoriList->firstItem() ?? 0 }} sampai {{ $kategoriList->lastItem() ?? 0 }} dari {{ $kategoriList->total() }} kategori
                </div>
                <div>
                    {{ $kategoriList->appends(request()->query())->links() }}
                </div>
            </div>
        @endif
    </div>
</div>

<form id="formToggleStatus" method="POST" class="hidden-form">
    @csrf
    @method('PATCH')
</form>

@include('master_data.kategori_penerimaan.partials.modal-create')
@include('master_data.kategori_penerimaan.partials.modal-edit')
@include('master_data.kategori_penerimaan.partials.modal-delete')

@endsection

@push('scripts')
    <script>
        window.appConfig = {
            baseUrl: "{{ route('master.kategori_penerimaan.index') }}",
            openModalOnLoad: @json(request('open') === 'create' ? 'modalCreateKategori' : null),
            openEditIdOnLoad: @json(request('open_edit') ? (int) request('open_edit') : null)
        };
    </script>
    <script src="{{ asset('js/master/kategori_penerimaan/kategori-penerimaan.js') }}?v={{ file_exists(public_path('js/master/kategori_penerimaan/kategori-penerimaan.js')) ? filemtime(public_path('js/master/kategori_penerimaan/kategori-penerimaan.js')) : time() }}"></script>
@endpush

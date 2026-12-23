@extends('layouts.app')

@section('title', 'Master Data Barang - ERP PT Mirasa')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/master/barang/barang-index.css') }}?v={{ file_exists(public_path('css/master/barang/barang-index.css')) ? filemtime(public_path('css/master/barang/barang-index.css')) : time() }}">
@endpush

@section('content')
<div class="brg-page-wrapper">

    {{-- 1. TOP HEADER SECTION (ALIGNED WITH PO PEMBELIAN) --}}
    <div class="brg-top-header">
        <div>
            <div class="brg-header-kicker">Master Data &amp; Katalog</div>
            <h1 class="brg-header-title">Master Data Barang</h1>
            <p class="brg-header-subtitle">
                Kelola data katalog bahan baku, barang dalam proses, kemasan, dan produk jadi.
            </p>
        </div>

        <div class="brg-header-actions">
            <a href="{{ route('master.barang.export.pdf') }}" target="_blank" class="btn-pill-outline" title="Buka & Cetak Katalog Dokumen PDF Resmi">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                </svg>
                <span>Cetak PDF</span>
            </a>

            <a href="{{ route('master.barang.export') }}" class="btn-pill-outline" title="Unduh Data Master Barang (.xlsx)">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
                <span>Ekspor Excel</span>
            </a>

            @if (Auth::user()?->canCreateMasterBarang())
                <button type="button" onclick="openImportBarangModal()" class="btn-pill-outline">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/>
                    </svg>
                    <span>Import Excel</span>
                </button>

                <button type="button" onclick="openCreateBarangModal()" class="btn-pill-dark">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
                    </svg>
                    <span>Tambah Barang Baru</span>
                </button>
            @endif
        </div>
    </div>

    {{-- FLASH ALERTS --}}
    @if(session('success'))
        <div class="brg-alert brg-alert-success" role="status">
            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if(session('error'))
        <div class="brg-alert brg-alert-error" role="alert">
            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    {{-- 2. KPI SUMMARY CARDS (MONOKROMATIK CLEAN ENTERPRISE) --}}
    <div class="brg-metrics-grid">
        <div class="brg-metric-card">
            <div class="brg-metric-top">
                <div class="brg-metric-header-left">
                    <span class="brg-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                        </svg>
                    </span>
                    <span class="brg-metric-label">Total Barang Aktif</span>
                </div>
                <span class="brg-metric-dots">&bull;&bull;&bull;</span>
            </div>
            <div class="brg-metric-value">{{ number_format($kpiStats['total'] ?? 0, 0, ',', '.') }}</div>
            <div class="brg-metric-footer">Seluruh item terdaftar di katalog</div>
        </div>

        <div class="brg-metric-card">
            <div class="brg-metric-top">
                <div class="brg-metric-header-left">
                    <span class="brg-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/>
                        </svg>
                    </span>
                    <span class="brg-metric-label">Kategori Jenis</span>
                </div>
                <span class="brg-metric-dots">&bull;&bull;&bull;</span>
            </div>
            <div class="brg-metric-value">{{ number_format($kpiStats['jenis_count'] ?? 0, 0, ',', '.') }}</div>
            <div class="brg-metric-footer">Klasifikasi rumpun barang aktif</div>
        </div>

        <div class="brg-metric-card">
            <div class="brg-metric-top">
                <div class="brg-metric-header-left">
                    <span class="brg-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                        </svg>
                    </span>
                    <span class="brg-metric-label">Pakai Safety Stock</span>
                </div>
                <span class="brg-metric-dots">&bull;&bull;&bull;</span>
            </div>
            <div class="brg-metric-value">{{ number_format($kpiStats['safety_stock'] ?? 0, 0, ',', '.') }}</div>
            <div class="brg-metric-footer">Memiliki batas minimum stok</div>
        </div>

        <div class="brg-metric-card">
            <div class="brg-metric-top">
                <div class="brg-metric-header-left">
                    <span class="brg-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </span>
                    <span class="brg-metric-label">Harga Standar Terisi</span>
                </div>
                <span class="brg-metric-dots">&bull;&bull;&bull;</span>
            </div>
            <div class="brg-metric-value">{{ number_format($kpiStats['harga_standar'] ?? 0, 0, ',', '.') }}</div>
            <div class="brg-metric-footer">Memiliki acuan harga beli</div>
        </div>
    </div>

    {{-- 3. MAIN DATA CARD --}}
    @php
        $currentJenisId = $jenisBarangId ?? (request()->filled('jenis_barang_id') ? (int) request('jenis_barang_id') : null);
        $hasActiveFilter = !empty($search) || !empty($currentJenisId);
    @endphp
    <div class="brg-main-card">
        {{-- Control Bar: Kategori Pills & Filter Form --}}
        <div class="brg-control-bar">
            <div class="brg-tabs-row">
                <div class="brg-status-pills">
                    <a href="{{ route('master.barang.index', array_filter(['search' => $search ?? null, 'per_page' => ($perPage ?? 15) != 15 ? $perPage : null])) }}"
                       class="brg-status-tab {{ empty($currentJenisId) ? 'active' : '' }}">
                        <span>Semua</span>
                        <span class="badge-count">{{ $kpiStats['total'] ?? 0 }}</span>
                    </a>
                    @foreach($jenisBarangList as $j)
                        <a href="{{ route('master.barang.index', array_filter(['jenis_barang_id' => $j->jenis_barang_id, 'search' => $search ?? null, 'per_page' => ($perPage ?? 15) != 15 ? $perPage : null])) }}"
                           class="brg-status-tab {{ (int) $currentJenisId === (int) $j->jenis_barang_id ? 'active' : '' }}">
                            <span>{{ $j->jenis_barang_nm }}</span>
                            <span class="badge-count">{{ $jenisCounts[$j->jenis_barang_id] ?? 0 }}</span>
                        </a>
                    @endforeach
                </div>
            </div>

            <form action="{{ route('master.barang.index') }}" method="GET" class="brg-filter-form">
                @if(($perPage ?? 15) != 15)
                    <input type="hidden" name="per_page" value="{{ $perPage }}">
                @endif

                <div class="brg-search-wrapper">
                    <span class="brg-search-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                    </span>
                    <input type="text"
                           name="search"
                           value="{{ $search ?? '' }}"
                           placeholder="Cari kode atau nama barang..."
                           class="brg-search-input">
                </div>

                <select name="jenis_barang_id" class="brg-select-control" onchange="this.form.submit()" aria-label="Filter Jenis Barang">
                    <option value="">Semua Jenis Barang</option>
                    @foreach($jenisBarangList as $j)
                        <option value="{{ $j->jenis_barang_id }}" {{ (int) $currentJenisId === (int) $j->jenis_barang_id ? 'selected' : '' }}>
                            {{ $j->jenis_barang_nm }} ({{ $j->jenis_barang_cd }})
                        </option>
                    @endforeach
                </select>

                <button type="submit" class="btn-brg-filter">Cari</button>

                @if($hasActiveFilter)
                    <a href="{{ route('master.barang.index', ($perPage ?? 15) != 15 ? ['per_page' => $perPage] : []) }}" class="btn-brg-reset" title="Reset Filter">
                        Reset
                    </a>
                @endif

                <div class="brg-total-badge">
                    Total Data: <strong>{{ number_format($barangs->total(), 0, ',', '.') }}</strong> barang
                </div>
            </form>
        </div>

        {{-- Table --}}
        <div class="brg-table-scroll">
            <table>
                <thead>
                    <tr>
                        <th class="col-no">No</th>
                        <th>Kode Barang</th>
                        <th>Nama Barang</th>
                        <th>Jenis</th>
                        <th>Satuan Dasar</th>
                        <th class="col-right">Stok Min.</th>
                        <th class="col-right">Harga Standar</th>
                        <th class="col-right col-aksi">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($barangs as $index => $item)
                        <tr>
                            <td class="col-no tabular-nums">{{ ($barangs->firstItem() ?? 1) + $index }}</td>
                            <td>
                                <span class="brg-code-chip">{{ $item->barang_cd }}</span>
                            </td>
                            <td>
                                <div class="brg-name-cell">{{ $item->barang_nm }}</div>
                                @if(!empty($item->kategori_output_cd))
                                    <div class="brg-subtext">{{ \App\Models\MasterData\MstBarang::KATEGORI_OUTPUT_LIST[$item->kategori_output_cd] ?? $item->kategori_output_cd }}</div>
                                @endif
                            </td>
                            <td>
                                <span class="brg-jenis-pill">
                                    {{ $item->jenisBarang->jenis_barang_nm ?? ($item->jenisBarang->jenis_barang_cd ?? '-') }}
                                </span>
                            </td>
                            <td>
                                <span class="brg-satuan-main">{{ $item->satuanDasar->satuan_nm ?? '-' }}</span>
                                <span class="brg-satuan-code">({{ $item->satuanDasar->satuan_cd ?? '-' }})</span>
                            </td>
                            <td class="col-right tabular-nums">
                                <span class="{{ (float) $item->batas_minimum_qty > 0 ? 'brg-min-active' : 'brg-min-zero' }}">
                                    {{ number_format((float) $item->batas_minimum_qty, 2, ',', '.') }}
                                </span>
                                <span class="brg-unit-suffix">{{ $item->satuanDasar->satuan_cd ?? '' }}</span>
                            </td>
                            <td class="col-right tabular-nums brg-price-cell">
                                Rp {{ number_format((float) $item->harga_beli_standar, 0, ',', '.') }}
                            </td>
                            <td class="col-right col-aksi">
                                <button type="button" class="btn-action-trigger" onclick="toggleSmartActionDropdown(this, event, 'dropdown-barang-{{ $item->barang_id }}')">
                                    <span>Aksi</span>
                                    <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                </button>
                                <div id="dropdown-barang-{{ $item->barang_id }}" class="action-dropdown-menu">
                                    <a href="{{ route('gudang.stok.index', ['search' => $item->barang_nm]) }}" class="action-dropdown-item">
                                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                                        <span>Cek Stok Gudang</span>
                                    </a>

                                    <a href="{{ route('gudang.stok.ledger', ['barang_id' => $item->barang_id]) }}" class="action-dropdown-item">
                                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                                        <span>Lihat Kartu Stok</span>
                                    </a>

                                    @if (Auth::user()?->canEditMasterBarang() || Auth::user()?->canDeleteMasterBarang())
                                        <div class="action-dropdown-divider"></div>
                                    @endif

                                    @if (Auth::user()?->canEditMasterBarang())
                                        <button type="button"
                                            class="action-dropdown-item"
                                            onclick="closeAllActionDropdowns(); editBarang(
                                                {{ $item->barang_id }},
                                                '{{ addslashes($item->barang_cd) }}',
                                                '{{ addslashes($item->barang_nm) }}',
                                                {{ $item->jenis_barang_id }},
                                                {{ $item->satuan_dasar_id }},
                                                '{{ $item->satuan_besar_id ?? '' }}',
                                                '{{ number_format($item->konversi_qty, 4, '.', '') }}',
                                                '{{ number_format($item->batas_minimum_qty ?? 0, 4, '.', '') }}',
                                                '{{ number_format($item->harga_beli_standar ?? 0, 2, '.', '') }}',
                                                '{{ number_format($item->harga_jual ?? 0, 2, '.', '') }}',
                                                '{{ number_format($item->harga_jual_idm_alfa ?? 0, 2, '.', '') }}',
                                                '{{ number_format($item->harga_jual_alfamidi ?? 0, 2, '.', '') }}',
                                                '{{ number_format($item->harga_jual_ifm_smg ?? 0, 2, '.', '') }}',
                                                '{{ number_format($item->harga_jual_ifm_ckl ?? 0, 2, '.', '') }}',
                                                '{{ $item->kategori_output_cd ?? '' }}'
                                            )">
                                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                            <span>Edit Data Barang</span>
                                        </button>
                                    @endif

                                    @if (Auth::user()?->canDeleteMasterBarang())
                                        <button type="button"
                                            class="action-dropdown-item danger-item"
                                            onclick="closeAllActionDropdowns(); openDeleteBarangModal({{ $item->barang_id }}, '{{ addslashes($item->barang_cd) }}', '{{ addslashes($item->barang_nm) }}')">
                                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                            <span>Hapus / Nonaktifkan</span>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="brg-empty-state">
                                Belum ada data master barang. Klik tombol <strong>Tambah Barang Baru</strong> di atas untuk mendaftarkan item.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Modern Pagination Footer --}}
        @include('master_data.barang.partials.pagination-modern')
    </div>
</div>

{{-- MODAL PARTIALS --}}
@include('master_data.barang.partials.modal-create')
@include('master_data.barang.partials.modal-edit')
@include('master_data.barang.partials.modal-import')
@include('master_data.barang.partials.modal-delete')

@push('scripts')
<script>
    window.masterBarangBaseUrl = "{{ url('master-barang') }}";
</script>
<script src="{{ asset('js/master/barang/barang-index.js') }}?v={{ file_exists(public_path('js/master/barang/barang-index.js')) ? filemtime(public_path('js/master/barang/barang-index.js')) : time() }}"></script>
@endpush
@endsection

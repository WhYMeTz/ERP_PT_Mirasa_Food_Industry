@extends('layouts.app')

@section('title', 'Formula Resep Produksi (BOM) - ERP PT Mirasa')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/master/barang/barang-index.css') }}?v={{ file_exists(public_path('css/master/barang/barang-index.css')) ? filemtime(public_path('css/master/barang/barang-index.css')) : time() }}">
    <link rel="stylesheet" href="{{ asset('css/master/resep/resep-index.css') }}?v={{ file_exists(public_path('css/master/resep/resep-index.css')) ? filemtime(public_path('css/master/resep/resep-index.css')) : time() }}">
@endpush

@section('content')
<div class="bom-page-wrapper">

    {{-- 1. TOP HEADER SECTION (SELARAS PO PEMBELIAN) --}}
    <div class="bom-top-header">
        <div>
            <div class="bom-header-kicker">Master Data &amp; Produksi</div>
            <h1 class="bom-header-title">Formula Resep Produksi (BOM)</h1>
            <p class="bom-header-subtitle">
                Standar komposisi bahan baku &amp; penolong untuk otomatisasi pengeluaran gudang (FEFO/FIFO) dan kalkulasi HPP.
            </p>
        </div>

        <div class="bom-header-actions">
            @if (Auth::user()?->canCreateMasterResep())
                <a href="{{ route('master.resep.create') }}" class="btn-pill-dark">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
                    </svg>
                    <span>Buat Formula Resep</span>
                </a>
            @endif
        </div>
    </div>

    {{-- 2. KPI SUMMARY CARDS (4 KOLOM MONOKROMATIK) --}}
    <div class="brg-metrics-grid">
        <div class="brg-metric-card">
            <div class="brg-metric-top">
                <div class="brg-metric-header-left">
                    <span class="brg-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                        </svg>
                    </span>
                    <span class="brg-metric-label">Total Formula Resep</span>
                </div>
                <span class="brg-metric-dots">&bull;&bull;&bull;</span>
            </div>
            <div class="brg-metric-value">{{ number_format($bomStats['total_resep'] ?? $bomList->total(), 0, ',', '.') }}</div>
            <div class="brg-metric-footer">Formula BOM aktif terdaftar</div>
        </div>

        <div class="brg-metric-card">
            <div class="brg-metric-top">
                <div class="brg-metric-header-left">
                    <span class="brg-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                        </svg>
                    </span>
                    <span class="brg-metric-label">Produk Target Terkover</span>
                </div>
                <span class="brg-metric-dots">&bull;&bull;&bull;</span>
            </div>
            <div class="brg-metric-value">{{ number_format($bomStats['produk_terkover'] ?? 0, 0, ',', '.') }}</div>
            <div class="brg-metric-footer">Produk output memiliki standar BOM</div>
        </div>

        <div class="brg-metric-card">
            <div class="brg-metric-top">
                <div class="brg-metric-header-left">
                    <span class="brg-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16"/>
                        </svg>
                    </span>
                    <span class="brg-metric-label">Total Baris Komposisi</span>
                </div>
                <span class="brg-metric-dots">&bull;&bull;&bull;</span>
            </div>
            <div class="brg-metric-value">{{ number_format($bomStats['total_komponen'] ?? 0, 0, ',', '.') }}</div>
            <div class="brg-metric-footer">Item bahan baku &amp; penolong aktif</div>
        </div>

        <div class="brg-metric-card">
            <div class="brg-metric-top">
                <div class="brg-metric-header-left">
                    <span class="brg-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                        </svg>
                    </span>
                    <span class="brg-metric-label">Rata-rata Bahan / Resep</span>
                </div>
                <span class="brg-metric-dots">&bull;&bull;&bull;</span>
            </div>
            <div class="brg-metric-value">{{ number_format($bomStats['rata_komponen'] ?? 0, 1, ',', '.') }}</div>
            <div class="brg-metric-footer">Komponen rata-rata tiap formula</div>
        </div>
    </div>

    {{-- 3. MAIN DATA CARD (FILTER + TABLE + PAGINATION) --}}
    <div class="bom-main-card">
        <div class="bom-control-bar">
            <form id="bomFilterForm" action="{{ route('master.resep.index') }}" method="GET" class="bom-filter-form">
                <div class="bom-search-wrapper">
                    <span class="bom-search-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                    </span>
                    <input type="text"
                           id="bomSearchInput"
                           name="search"
                           value="{{ $search ?? '' }}"
                           placeholder="Cari kode resep, nama resep, atau produk target..."
                           class="bom-search-input"
                           autocomplete="off">
                </div>

                @if (request('per_page'))
                    <input type="hidden" name="per_page" value="{{ request('per_page') }}">
                @endif

                @if (!empty($search))
                    <x-btn-reset :href="route('master.resep.index')" title="Reset Pencarian" />
                @endif

                <div class="bom-total-badge">
                    Total: <strong>{{ number_format($bomList->total(), 0, ',', '.') }}</strong> resep
                </div>
            </form>
        </div>

        <div style="overflow-x: auto;">
            <table>
                <thead>
                    <tr>
                        <th style="width: 50px; text-align: center;">No</th>
                        <th style="min-width: 140px;">No. Resep</th>
                        <th style="min-width: 210px;">Nama Formula Resep</th>
                        <th style="min-width: 240px;">Produk Target (Output)</th>
                        <th style="min-width: 140px; text-align: right;">Ukuran Batch</th>
                        <th style="min-width: 120px; text-align: center;">Komponen</th>
                        <th style="min-width: 180px;">Catatan</th>
                        <th style="width: 110px; text-align: right;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($bomList as $index => $bom)
                        @php
                            $satuanTarget = $bom->barangJadi?->satuanDasar?->satuan_nm ?? 'Unit';
                            $jenisCd = strtoupper((string) ($bom->barangJadi?->jenisBarang?->jenis_barang_cd ?? ''));
                        @endphp
                        <tr>
                            <td style="text-align: center; color: #64748b;" class="tabular-nums">
                                {{ $bomList->firstItem() + $index }}
                            </td>
                            <td>
                                <a href="javascript:void(0)"
                                   onclick="openResepDetailModal({{ $bom->bom_id }})"
                                   class="bom-table-no"
                                   title="Lihat detail formula resep">
                                    {{ $bom->bom_no }}
                                </a>
                            </td>
                            <td>
                                <a href="{{ route('master.resep.show', $bom->bom_id) }}" class="bom-table-name">
                                    {{ $bom->bom_nm }}
                                </a>
                            </td>
                            <td>
                                @if ($bom->barangJadi)
                                    <div style="font-weight: 600; color: #0f172a;">
                                        [{{ $bom->barangJadi->barang_cd }}] {{ $bom->barangJadi->barang_nm }}
                                    </div>
                                    <span class="bom-table-subtext">
                                        @if ($jenisCd)
                                            <span class="bom-badge-jenis">{{ $jenisCd }}</span>
                                        @endif
                                        <span>{{ $satuanTarget }}</span>
                                    </span>
                                @else
                                    <span style="color: #94a3b8;">-</span>
                                @endif
                            </td>
                            <td style="text-align: right; font-weight: 700; color: #0f172a;" class="tabular-nums">
                                {{ number_format((float) $bom->batch_ukuran_qty, 0, ',', '.') }}
                                <span style="font-weight: 500; color: #64748b; font-size: 0.75rem;">{{ $satuanTarget }}</span>
                            </td>
                            <td style="text-align: center;">
                                <span class="bom-badge-count tabular-nums">
                                    {{ $bom->details->count() }} Bahan
                                </span>
                            </td>
                            <td style="color: #64748b; max-width: 240px;">
                                {{ Str::limit($bom->catatan_txt ?? '-', 55) }}
                            </td>
                            <td style="text-align: right; vertical-align: middle;">
                                <button type="button"
                                        class="btn-action-trigger"
                                        onclick="toggleSmartActionDropdown(this, event, 'action-menu-{{ $bom->bom_id }}')">
                                    <span>Aksi</span>
                                    <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                </button>

                                <div id="action-menu-{{ $bom->bom_id }}" class="action-dropdown-menu">
                                    <button type="button"
                                            class="action-dropdown-item"
                                            onclick="closeAllActionDropdowns(); openResepDetailModal({{ $bom->bom_id }})">
                                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                        <span>Lihat Detail</span>
                                    </button>

                                    <a href="{{ route('master.resep.show', $bom->bom_id) }}" class="action-dropdown-item">
                                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                        <span>Halaman Lengkap</span>
                                    </a>

                                    @if (Auth::user()?->canEditMasterResep())
                                        <a href="{{ route('master.resep.edit', $bom->bom_id) }}" class="action-dropdown-item">
                                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                            <span>Edit Formula</span>
                                        </a>
                                    @endif

                                    @if (Auth::user()?->canDeleteMasterResep())
                                        <div class="action-dropdown-divider"></div>
                                        <button type="button"
                                                class="action-dropdown-item danger-item"
                                                onclick="closeAllActionDropdowns(); openDeleteResepModal({{ $bom->bom_id }}, '{{ addslashes($bom->bom_no) }}', '{{ addslashes($bom->bom_nm) }}', '{{ addslashes($bom->barangJadi?->barang_nm ?? '-') }}', '{{ number_format((float) $bom->batch_ukuran_qty, 0, ',', '.') }} {{ addslashes($satuanTarget) }}')">
                                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                            <span>Hapus Formula</span>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="bom-empty-state">
                                <div class="bom-empty-icon">
                                    <svg width="22" height="22" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                    </svg>
                                </div>
                                <strong class="bom-empty-title">Belum Ada Formula Resep</strong>
                                <p class="bom-empty-desc">
                                    Buat formula resep BOM pertama untuk otomatisasi kalkulasi kebutuhan bahan baku dan alokasi batch FEFO/FIFO.
                                </p>
                                @if (Auth::user()?->canCreateMasterResep())
                                    <a href="{{ route('master.resep.create') }}" class="btn-pill-dark">
                                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
                                        </svg>
                                        <span>Buat Formula Baru</span>
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @include('master_data.resep.partials.pagination-modern')
    </div>
</div>

{{-- MODALS --}}
@include('master_data.resep.partials.modal-detail')
@include('master_data.resep.partials.modal-delete')

@endsection

@push('scripts')
    <script>
        window.appConfig = {
            resepBaseUrl: "{{ url('master-resep') }}"
        };

        (function () {
            const searchInput = document.getElementById('bomSearchInput');
            const filterForm = document.getElementById('bomFilterForm');
            if (searchInput && filterForm) {
                let debounceTimer = null;
                searchInput.addEventListener('input', function () {
                    clearTimeout(debounceTimer);
                    debounceTimer = setTimeout(function () {
                        filterForm.submit();
                    }, 450);
                });
            }
        })();
    </script>
    <script src="{{ asset('js/master/resep/resep-index.js') }}?v={{ file_exists(public_path('js/master/resep/resep-index.js')) ? filemtime(public_path('js/master/resep/resep-index.js')) : time() }}"></script>
@endpush

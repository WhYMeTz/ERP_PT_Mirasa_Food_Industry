@extends('layouts.app')

@section('title', 'Transfer Antar-Gudang - ERP PT Mirasa Food Industry')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/gudang/transfer/transfer-index.css') }}?v={{ file_exists(public_path('css/gudang/transfer/transfer-index.css')) ? filemtime(public_path('css/gudang/transfer/transfer-index.css')) : time() }}">
@endpush

@section('content')
@php
    $currentStatus = $filters['status_st'] ?? '';
    $hasActiveFilter = !empty($filters['search']) || !empty($filters['gudang_asal_id']) || !empty($filters['gudang_tujuan_id']) || !empty($currentStatus) || !empty($filters['start_date']) || !empty($filters['end_date']);
@endphp
<div class="transfer-page-wrapper">
    {{-- 1. TOP HEADER --}}
    <div class="transfer-top-header">
        <div>
            <div class="transfer-header-kicker">Gudang &amp; Logistik</div>
            <h1 class="transfer-header-title">Transfer Antar-Gudang</h1>
            <p class="transfer-header-subtitle">
                Pemindahan fisik bahan baku, kemasan, atau produk antar-lokasi simpan secara terpantau.
            </p>
        </div>

        <div class="transfer-header-actions">
            <a href="{{ route('gudang.transfer.export', request()->query()) }}" class="btn-pill-outline">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                </svg>
                <span>Export CSV</span>
            </a>

            @if(Auth::user()?->canCreateTransfer())
                <a href="{{ route('gudang.transfer.create') }}" class="btn-pill-dark">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
                    </svg>
                    <span>Catat Transfer Baru</span>
                </a>
            @endif
        </div>
    </div>

    @if(session('success'))
        <div class="transfer-flash-banner transfer-flash-success">
            <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if(session('error'))
        <div class="transfer-flash-banner transfer-flash-error">
            <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    {{-- 2. KPI CARDS (4 KOLOM SERAGAM) --}}
    <div class="transfer-metrics-grid">
        <div class="transfer-metric-card">
            <div class="transfer-metric-top">
                <div class="transfer-metric-header-left">
                    <span class="transfer-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/>
                        </svg>
                    </span>
                    <span class="transfer-metric-label">Total Transfer</span>
                </div>
                <span class="transfer-metric-dots">&bull;&bull;&bull;</span>
            </div>
            <div class="transfer-metric-value">{{ number_format($kpiCounts['total'] ?? 0) }}</div>
            <div class="transfer-metric-footer">Seluruh dokumen mutasi aktif</div>
        </div>

        <div class="transfer-metric-card">
            <div class="transfer-metric-top">
                <div class="transfer-metric-header-left">
                    <span class="transfer-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </span>
                    <span class="transfer-metric-label">Dalam Perjalanan</span>
                </div>
                <span class="transfer-metric-dots">&bull;&bull;&bull;</span>
            </div>
            <div class="transfer-metric-value">{{ number_format($kpiCounts['in_transit'] ?? 0) }}</div>
            <div class="transfer-metric-footer">Status IN_TRANSIT &bull; Menunggu terima</div>
        </div>

        <div class="transfer-metric-card">
            <div class="transfer-metric-top">
                <div class="transfer-metric-header-left">
                    <span class="transfer-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                        </svg>
                    </span>
                    <span class="transfer-metric-label">Selesai</span>
                </div>
                <span class="transfer-metric-dots">&bull;&bull;&bull;</span>
            </div>
            <div class="transfer-metric-value">{{ number_format($kpiCounts['completed'] ?? 0) }}</div>
            <div class="transfer-metric-footer">COMPLETED &amp; POSTED</div>
        </div>

        <div class="transfer-metric-card">
            <div class="transfer-metric-top">
                <div class="transfer-metric-header-left">
                    <span class="transfer-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </span>
                    <span class="transfer-metric-label">Dibatalkan</span>
                </div>
                <span class="transfer-metric-dots">&bull;&bull;&bull;</span>
            </div>
            <div class="transfer-metric-value">{{ number_format($kpiCounts['void'] ?? 0) }}</div>
            <div class="transfer-metric-footer">Dokumen status VOID</div>
        </div>
    </div>

    {{-- 3. MAIN DATA CARD --}}
    <div class="transfer-main-card">
        <div class="transfer-control-bar">
            <div class="transfer-tabs-row">
                <div class="po-status-pills">
                    <a href="{{ route('gudang.transfer.index', array_merge(request()->except(['status_st', 'page']), ['per_page' => $perPage])) }}"
                       class="po-status-tab {{ empty($currentStatus) ? 'active' : '' }}">
                        <span>Semua</span>
                        <span class="badge-count">{{ $kpiCounts['total'] ?? 0 }}</span>
                    </a>
                    <a href="{{ route('gudang.transfer.index', array_merge(request()->except(['status_st', 'page']), ['status_st' => 'IN_TRANSIT', 'per_page' => $perPage])) }}"
                       class="po-status-tab {{ $currentStatus === 'IN_TRANSIT' ? 'active' : '' }}">
                        <span>Perlu Diterima (In-Transit)</span>
                        <span class="badge-count">{{ $kpiCounts['in_transit'] ?? 0 }}</span>
                    </a>
                    <a href="{{ route('gudang.transfer.index', array_merge(request()->except(['status_st', 'page']), ['status_st' => 'SELESAI', 'per_page' => $perPage])) }}"
                       class="po-status-tab {{ in_array($currentStatus, ['SELESAI', 'COMPLETED', 'POSTED'], true) ? 'active' : '' }}">
                        <span>Selesai</span>
                        <span class="badge-count">{{ $kpiCounts['completed'] ?? 0 }}</span>
                    </a>
                    <a href="{{ route('gudang.transfer.index', array_merge(request()->except(['status_st', 'page']), ['status_st' => 'VOID', 'per_page' => $perPage])) }}"
                       class="po-status-tab {{ $currentStatus === 'VOID' ? 'active' : '' }}">
                        <span>Dibatalkan</span>
                        <span class="badge-count">{{ $kpiCounts['void'] ?? 0 }}</span>
                    </a>
                </div>

                <div class="transfer-total-badge">
                    Total: <strong>{{ number_format($transfers->total()) }}</strong> dokumen
                </div>
            </div>

            <form method="GET" action="{{ route('gudang.transfer.index') }}" class="transfer-filter-form">
                <input type="hidden" name="per_page" value="{{ $perPage }}">
                <div class="transfer-search-wrapper">
                    <span class="transfer-search-icon">
                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                    </span>
                    <input type="text" name="search" value="{{ $filters['search'] ?? '' }}" class="transfer-filter-input transfer-search-input" placeholder="No. Transfer / Surat Jalan / Sopir / Nopol...">
                </div>

                <select name="gudang_asal_id" class="transfer-filter-select" aria-label="Gudang Asal">
                    <option value="">Semua Gudang Asal</option>
                    @foreach ($gudangList as $gdg)
                        <option value="{{ $gdg->gudang_id }}" {{ ($filters['gudang_asal_id'] ?? '') == $gdg->gudang_id ? 'selected' : '' }}>
                            {{ $gdg->gudang_nm }} ({{ $gdg->gudang_cd }})
                        </option>
                    @endforeach
                </select>

                <select name="gudang_tujuan_id" class="transfer-filter-select" aria-label="Gudang Tujuan">
                    <option value="">Semua Gudang Tujuan</option>
                    @foreach ($gudangList as $gdg)
                        <option value="{{ $gdg->gudang_id }}" {{ ($filters['gudang_tujuan_id'] ?? '') == $gdg->gudang_id ? 'selected' : '' }}>
                            {{ $gdg->gudang_nm }} ({{ $gdg->gudang_cd }})
                        </option>
                    @endforeach
                </select>

                <select name="status_st" class="transfer-filter-select" aria-label="Status Transfer">
                    <option value="">Semua Status</option>
                    <option value="IN_TRANSIT" {{ $currentStatus === 'IN_TRANSIT' ? 'selected' : '' }}>IN_TRANSIT</option>
                    <option value="COMPLETED" {{ $currentStatus === 'COMPLETED' ? 'selected' : '' }}>COMPLETED</option>
                    <option value="POSTED" {{ $currentStatus === 'POSTED' ? 'selected' : '' }}>POSTED</option>
                    <option value="VOID" {{ $currentStatus === 'VOID' ? 'selected' : '' }}>VOID</option>
                </select>

                <input type="date" name="start_date" value="{{ $filters['start_date'] ?? '' }}" class="transfer-filter-input" aria-label="Tanggal Mulai" title="Tanggal Mulai">
                <input type="date" name="end_date" value="{{ $filters['end_date'] ?? '' }}" class="transfer-filter-input" aria-label="Tanggal Akhir" title="Tanggal Akhir">

                <div class="transfer-filter-actions">
                    <button type="submit" class="btn-transfer-filter">Filter</button>
                    @if($hasActiveFilter)
                        <a href="{{ route('gudang.transfer.index', ['per_page' => $perPage]) }}" class="btn-transfer-reset">Reset</a>
                    @endif
                </div>
            </form>
        </div>

        {{-- DATA TABLE --}}
        <div class="transfer-table-responsive">
            <table class="transfer-table">
                <thead>
                    <tr>
                        <th class="col-no">No</th>
                        <th class="col-doc">No. Transfer</th>
                        <th class="col-tgl">Tanggal</th>
                        <th class="col-asal">Gudang Asal</th>
                        <th class="col-tujuan">Gudang Tujuan</th>
                        <th class="col-qty">Total Item</th>
                        <th class="col-status">Status</th>
                        <th class="col-aksi">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($transfers as $idx => $row)
                        @php $menuId = 'actionMenuTransfer_' . $row->transfer_id; @endphp
                        <tr>
                            <td class="cell-center cell-no">{{ $transfers->firstItem() + $idx }}</td>
                            <td>
                                <a href="{{ route('gudang.transfer.show', $row->transfer_id) }}" class="transfer-doc-link">
                                    {{ $row->transfer_no }}
                                </a>
                                @if($row->no_surat_jalan)
                                    <div class="transfer-subtext">SJ: {{ $row->no_surat_jalan }}</div>
                                @endif
                            </td>
                            <td>{{ Carbon\Carbon::parse($row->transfer_tgl)->format('d/m/Y') }}</td>
                            <td>
                                <div class="transfer-gudang-name">{{ $row->gudangAsal?->gudang_nm ?? '-' }}</div>
                                <div class="transfer-gudang-code">[{{ $row->gudangAsal?->gudang_cd ?? '-' }}]</div>
                            </td>
                            <td>
                                <div class="transfer-gudang-name">{{ $row->gudangTujuan?->gudang_nm ?? '-' }}</div>
                                <div class="transfer-gudang-code">[{{ $row->gudangTujuan?->gudang_cd ?? '-' }}]</div>
                            </td>
                            <td class="cell-right">
                                <div class="transfer-qty-val">{{ number_format($row->total_qty, 1, ',', '.') }}</div>
                                <div class="transfer-subtext">{{ $row->details->count() }} Baris</div>
                            </td>
                            <td class="cell-center">
                                @if($row->isInTransit())
                                    <span class="transfer-pill-dot is-transit">
                                        <span class="dot"></span>
                                        <span>Dalam Perjalanan</span>
                                    </span>
                                @elseif($row->status_st === 'COMPLETED')
                                    <span class="transfer-pill-dot is-completed">
                                        <span class="dot"></span>
                                        <span>COMPLETED</span>
                                    </span>
                                @elseif($row->isPosted())
                                    <span class="transfer-pill-dot is-posted">
                                        <span class="dot"></span>
                                        <span>POSTED</span>
                                    </span>
                                @else
                                    <span class="transfer-pill-dot is-void">
                                        <span class="dot"></span>
                                        <span>VOID</span>
                                    </span>
                                @endif
                            </td>
                            <td class="cell-center">
                                <button type="button" class="btn-action-trigger" onclick="toggleSmartActionDropdown(this, event, '{{ $menuId }}')">
                                    <span>Aksi</span>
                                    <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                                    </svg>
                                </button>
                                <div id="{{ $menuId }}" class="action-dropdown-menu">
                                    <a href="{{ route('gudang.transfer.show', $row->transfer_id) }}" class="action-dropdown-item">
                                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                        </svg>
                                        <span>Lihat Dokumen</span>
                                    </a>
                                    <a href="{{ route('gudang.transfer.pdf', $row->transfer_id) }}" target="_blank" class="action-dropdown-item">
                                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                                        </svg>
                                        <span>Cetak Surat Jalan</span>
                                    </a>
                                    @if($row->isInTransit() && (!auth()->user() || auth()->user()->canAccessGudang((int) $row->gudang_tujuan_id)))
                                        @php
                                            $receiveItemsPayload = $row->details->map(function ($d) {
                                                return [
                                                    'transfer_dtl_id' => $d->transfer_dtl_id,
                                                    'barang_cd'       => $d->barang?->barang_cd ?? '-',
                                                    'barang_nm'       => $d->barang?->barang_nm ?? '-',
                                                    'batch_no'        => $d->batch_no,
                                                    'grade_cd'        => $d->grade_cd ?: 'NON-GRADE',
                                                    'qty_transfer'    => (float) $d->qty_transfer,
                                                    'satuan_nm'       => $d->barang?->satuanDasar?->satuan_nm ?? 'Unit',
                                                ];
                                            })->values();
                                        @endphp
                                        <button type="button"
                                                class="action-dropdown-item"
                                                data-items='@json($receiveItemsPayload)'
                                                onclick="openReceiveTransferModal({{ $row->transfer_id }}, '{{ $row->transfer_no }}', this)">
                                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                            </svg>
                                            <span>Konfirmasi Terima Barang</span>
                                        </button>
                                    @endif
                                    @if(($row->isPosted() || $row->isInTransit()) && Auth::user()?->canVoidTransfer())
                                        <div class="action-dropdown-divider"></div>
                                        <button type="button" class="action-dropdown-item danger-item" onclick="openVoidTransferModal({{ $row->transfer_id }}, '{{ $row->transfer_no }}')">
                                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                            </svg>
                                            <span>Batalkan (VOID)</span>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="transfer-empty-cell">
                                <div class="transfer-empty-state">
                                    <svg width="34" height="34" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/>
                                    </svg>
                                    <span class="transfer-empty-title">Belum ada dokumen transfer antar-gudang</span>
                                    <span class="transfer-empty-desc">Klik tombol Catat Transfer Baru untuk memindahkan stok fisik antar-gudang.</span>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- MODERN PAGINATION & BARIS SELECTOR --}}
        @if($transfers->total() > 0)
            <div class="transfer-pagination-container">
                <div class="transfer-pagination-info">
                    <span>
                        Menampilkan <strong>{{ $transfers->firstItem() ?? 0 }}</strong> &ndash; <strong>{{ $transfers->lastItem() ?? 0 }}</strong> dari <strong>{{ number_format($transfers->total(), 0, ',', '.') }}</strong> dokumen
                    </span>

                    <div class="transfer-per-page-selector">
                        <label for="transferPerPageSelect">Baris:</label>
                        <select id="transferPerPageSelect" class="transfer-per-page-control" onchange="changeTransferPerPage(this.value)">
                            @foreach ([10, 15, 25, 50] as $size)
                                <option value="{{ $size }}" {{ ($perPage ?? 15) == $size ? 'selected' : '' }}>{{ $size }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                @if($transfers->hasPages())
                    <div class="transfer-pagination-nav">
                        @if($transfers->onFirstPage())
                            <span class="transfer-page-btn disabled" aria-disabled="true">
                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                                <span>Prev</span>
                            </span>
                        @else
                            <a href="{{ $transfers->previousPageUrl() }}" class="transfer-page-btn" rel="prev">
                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                                <span>Prev</span>
                            </a>
                        @endif

                        <div class="transfer-page-numbers">
                            @php
                                $currentPage = $transfers->currentPage();
                                $lastPage = $transfers->lastPage();
                                $start = max(1, $currentPage - 1);
                                $end = min($lastPage, $currentPage + 1);
                                if ($currentPage <= 2) {
                                    $end = min($lastPage, 4);
                                }
                                if ($currentPage >= $lastPage - 1) {
                                    $start = max(1, $lastPage - 3);
                                }
                            @endphp

                            @if($start > 1)
                                <a href="{{ $transfers->url(1) }}" class="transfer-page-number">1</a>
                                @if($start > 2)
                                    <span class="transfer-page-dots">&hellip;</span>
                                @endif
                            @endif

                            @for($page = $start; $page <= $end; $page++)
                                @if($page == $currentPage)
                                    <span class="transfer-page-number active">{{ $page }}</span>
                                @else
                                    <a href="{{ $transfers->url($page) }}" class="transfer-page-number">{{ $page }}</a>
                                @endif
                            @endfor

                            @if($end < $lastPage)
                                @if($end < $lastPage - 1)
                                    <span class="transfer-page-dots">&hellip;</span>
                                @endif
                                <a href="{{ $transfers->url($lastPage) }}" class="transfer-page-number">{{ $lastPage }}</a>
                            @endif
                        </div>

                        @if($transfers->hasMorePages())
                            <a href="{{ $transfers->nextPageUrl() }}" class="transfer-page-btn" rel="next">
                                <span>Next</span>
                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                            </a>
                        @else
                            <span class="transfer-page-btn disabled" aria-disabled="true">
                                <span>Next</span>
                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                            </span>
                        @endif
                    </div>
                @endif
            </div>
        @endif
    </div>
</div>

@include('gudang.transfer.partials.modal-void')
@include('gudang.transfer.partials.modal-receive')
@endsection

@push('scripts')
    <script>
        window.transferConfig = {
            voidUrlTemplate: "{{ route('gudang.transfer.void', ['id' => '__ID__']) }}",
            receiveUrlTemplate: "{{ route('gudang.transfer.receive', ['id' => '__ID__']) }}"
        };
    </script>
    <script src="{{ asset('js/gudang/transfer/transfer-index.js') }}?v={{ file_exists(public_path('js/gudang/transfer/transfer-index.js')) ? filemtime(public_path('js/gudang/transfer/transfer-index.js')) : time() }}"></script>
@endpush

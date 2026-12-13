@extends('layouts.app')

@section('title', 'Retur Pembelian (Pengembalian Barang ke Supplier) - ERP PT Mirasa')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/gudang/retur/retur-index.css') }}?v={{ file_exists(public_path('css/gudang/retur/retur-index.css')) ? filemtime(public_path('css/gudang/retur/retur-index.css')) : time() }}">
@endpush

@section('content')
<div class="retur-page-header">
    <div>
        <h1 class="retur-page-title">Retur Pembelian (Outbound Retur)</h1>
        <p class="retur-page-subtitle">
            Catatan pengembalian bahan baku dan bahan penolong cacat mutu ke supplier (pemotongan stok dan penyesuaian PO/tagihan).
        </p>
    </div>
    <div class="retur-header-actions">
        <a href="{{ route('gudang.retur.export', request()->query()) }}" class="retur-btn-export" title="Export data retur pembelian ke CSV">
            <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
            <span>Export CSV</span>
        </a>
        @if (Auth::user()?->canCreateRetur())
            <a href="{{ route('gudang.retur.create') }}" class="retur-btn-create">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                <span>Catat Retur Pembelian</span>
            </a>
        @endif
    </div>
</div>

{{-- 4 KARTU METRIK OPERASIONAL --}}
<div class="retur-kpi-grid">
    <div class="retur-kpi-card">
        <div class="retur-kpi-top">
            <div>
                <span class="retur-kpi-label">Semua Dokumen Retur</span>
                <div class="retur-kpi-value">{{ number_format($kpis['total'] ?? 0) }}</div>
            </div>
            <div class="retur-kpi-icon">
                <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
            </div>
        </div>
        <div class="retur-kpi-sub">Total surat jalan pengembalian fisik</div>
    </div>

    <div class="retur-kpi-card">
        <div class="retur-kpi-top">
            <div>
                <span class="retur-kpi-label">Retur Hari Ini</span>
                <div class="retur-kpi-value">{{ number_format($kpis['today'] ?? 0) }}</div>
            </div>
            <div class="retur-kpi-icon">
                <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
        </div>
        <div class="retur-kpi-sub">Barang ditarik ke supplier hari ini</div>
    </div>

    <div class="retur-kpi-card">
        <div class="retur-kpi-top">
            <div>
                <span class="retur-kpi-label">Total Item Diretur</span>
                <div class="retur-kpi-value">
                    {{ number_format($ringkasan['total_item_count'] ?? 0) }}
                    <span class="retur-kpi-unit">Rincian</span>
                </div>
            </div>
            <div class="retur-kpi-icon">
                <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
            </div>
        </div>
        <div class="retur-kpi-sub">
            {{ number_format($ringkasan['singkong_qty'] ?? 0, 0, ',', '.') }} kg singkong &bull; {{ number_format($ringkasan['bumbu_minyak_qty'] ?? 0, 0, ',', '.') }} kg penolong
        </div>
    </div>

    <div class="retur-kpi-card">
        <div class="retur-kpi-top">
            <div>
                <span class="retur-kpi-label">Total Nilai Retur</span>
                <div class="retur-kpi-value mono">
                    Rp {{ number_format($ringkasan['grand_total_nilai'] ?? ($kpis['total_nominal'] ?? 0), 0, ',', '.') }}
                </div>
            </div>
            <div class="retur-kpi-icon">
                <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
            </div>
        </div>
        <div class="retur-kpi-sub">
            {{ $kpis['replace'] ?? 0 }} kirim ulang &bull; {{ $kpis['credit_note'] ?? 0 }} potong tagihan &bull; {{ $kpis['refund_tunai'] ?? 0 }} refund
        </div>
    </div>
</div>

{{-- TAB FILTER KATEGORI BAHAN --}}
<div class="retur-category-bar">
    <div class="retur-segmented-group">
        <a href="{{ route('gudang.retur.index', array_merge(request()->except('kategori', 'page'), ['kategori' => null])) }}"
           class="retur-segment-tab {{ empty($kategori) ? 'active' : '' }}">
            <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16"/></svg>
            <span>Semua Bahan</span>
            <span class="retur-segment-count">{{ number_format($ringkasan['total_item_count'] ?? 0) }}</span>
        </a>

        <a href="{{ route('gudang.retur.index', array_merge(request()->except('kategori', 'page'), ['kategori' => 'BAHAN_BAKU'])) }}"
           class="retur-segment-tab {{ $kategori === 'BAHAN_BAKU' ? 'active' : '' }}">
            <span>Bahan Baku (Singkong)</span>
            <span class="retur-segment-count">{{ number_format($ringkasan['singkong_qty'] ?? 0, 0, ',', '.') }} kg</span>
        </a>

        <a href="{{ route('gudang.retur.index', array_merge(request()->except('kategori', 'page'), ['kategori' => 'BAHAN_PENOLONG'])) }}"
           class="retur-segment-tab {{ $kategori === 'BAHAN_PENOLONG' ? 'active' : '' }}">
            <span>Bahan Penolong &amp; Bumbu</span>
            <span class="retur-segment-count">{{ number_format($ringkasan['bumbu_minyak_qty'] ?? 0, 0, ',', '.') }} kg</span>
        </a>

        <a href="{{ route('gudang.retur.index', array_merge(request()->except('kategori', 'page'), ['kategori' => 'KEMASAN'])) }}"
           class="retur-segment-tab {{ $kategori === 'KEMASAN' ? 'active' : '' }}">
            <span>Kemasan &amp; Dus</span>
            <span class="retur-segment-count">{{ number_format($ringkasan['kemasan_qty'] ?? 0, 0, ',', '.') }} unit</span>
        </a>
    </div>

    @if (!empty($kategori))
        <a href="{{ route('gudang.retur.index', array_merge(request()->except('kategori', 'page'), ['kategori' => null])) }}"
           class="retur-reset-cat-btn">
            <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            <span>Reset Kategori</span>
        </a>
    @endif
</div>

{{-- WADAH TABEL UTAMA --}}
<div class="retur-table-card">
    <div class="retur-view-bar">
        <div class="retur-view-switcher">
            <a href="{{ route('gudang.retur.index', array_merge(request()->query(), ['view' => 'item'])) }}"
               class="retur-view-tab {{ $viewType === 'item' ? 'active' : '' }}">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M3 14h18m-9-4v8m-7 4h14a2 2 0 002-2V6a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                <span>Buku Rekap Retur (Per Item)</span>
            </a>
            <a href="{{ route('gudang.retur.index', array_merge(request()->query(), ['view' => 'header'])) }}"
               class="retur-view-tab {{ $viewType === 'header' ? 'active' : '' }}">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                <span>Daftar Dokumen Surat Jalan Retur</span>
            </a>
        </div>

        <div class="retur-total-counter">
            <span>Total Hasil:</span>
            <strong>{{ $dataList->total() }}</strong>
            <span>{{ $viewType === 'item' ? 'baris data item' : 'dokumen' }}</span>
        </div>
    </div>

    <div class="retur-filter-toolbar">
        <form action="{{ route('gudang.retur.index') }}" method="GET" class="retur-filter-form">
            <input type="hidden" name="view" value="{{ $viewType }}">
            <input type="hidden" name="kategori" value="{{ $kategori ?? '' }}">
            <input type="hidden" name="per_page" value="{{ $perPage ?? 15 }}">

            <div class="retur-filter-search">
                <input type="text" name="search" value="{{ $search ?? '' }}"
                       placeholder="Cari No Retur, Batch, Supplier, Alasan..."
                       class="form-control retur-filter-input">
            </div>

            <div class="retur-filter-select">
                <select name="barang_id" class="form-control retur-filter-input">
                    <option value="">-- Semua Barang --</option>
                    @foreach ($barangList as $b)
                        <option value="{{ $b->barang_id }}" {{ (string) $barangId === (string) $b->barang_id ? 'selected' : '' }}>
                            {{ $b->barang_nm }} ({{ $b->barang_cd }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="retur-filter-select">
                <select name="supplier_id" class="form-control retur-filter-input">
                    <option value="">-- Semua Supplier --</option>
                    @foreach ($suppliers as $sup)
                        <option value="{{ $sup->supplier_id }}" {{ (string) $supplierId === (string) $sup->supplier_id ? 'selected' : '' }}>
                            {{ $sup->supplier_nm }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="retur-filter-tindakan">
                <select name="tindakan" class="form-control retur-filter-input">
                    <option value="">-- Semua Tindakan --</option>
                    <option value="REPLACE" {{ $tindakan === 'REPLACE' ? 'selected' : '' }}>Minta Kirim Ulang (Replace)</option>
                    <option value="CREDIT_NOTE" {{ $tindakan === 'CREDIT_NOTE' ? 'selected' : '' }}>Potong Tagihan (Credit Note)</option>
                    <option value="REFUND_TUNAI" {{ $tindakan === 'REFUND_TUNAI' ? 'selected' : '' }}>Refund Tunai / Transfer</option>
                </select>
            </div>

            <div class="retur-filter-select">
                <select name="status" class="form-control retur-filter-input" title="Filter Status Dokumen">
                    <option value="">-- Semua Status --</option>
                    <option value="COMPLETED" {{ ($status ?? '') === 'COMPLETED' ? 'selected' : '' }}>COMPLETED</option>
                    <option value="CANCELLED" {{ ($status ?? '') === 'CANCELLED' ? 'selected' : '' }}>CANCELLED</option>
                </select>
            </div>

            <div class="retur-filter-select">
                <select name="claim_status" class="form-control retur-filter-input" title="Filter Status Klaim / Penyelesaian">
                    <option value="">-- Semua Status Klaim --</option>
                    <option value="PENDING" {{ ($claimStatus ?? '') === 'PENDING' ? 'selected' : '' }}>Belum Diklaim / Menunggu</option>
                    <option value="SETTLED" {{ ($claimStatus ?? '') === 'SETTLED' ? 'selected' : '' }}>Sudah Diklaim / Selesai</option>
                </select>
            </div>

            @if ($gudangList->count() > 1)
                <div class="retur-filter-select">
                    <select name="gudang_id" class="form-control retur-filter-input">
                        <option value="">-- Semua Gudang --</option>
                        @foreach ($gudangList as $gd)
                            <option value="{{ $gd->gudang_id }}" {{ (string) $gudangId === (string) $gd->gudang_id ? 'selected' : '' }}>
                                {{ $gd->gudang_nm }}
                            </option>
                        @endforeach
                    </select>
                </div>
            @endif

            <div class="retur-filter-dates">
                <input type="date" name="start_date" value="{{ $startDate ?? '' }}" class="form-control retur-date-input" title="Tanggal Awal">
                <span class="retur-date-sep">s/d</span>
                <input type="date" name="end_date" value="{{ $endDate ?? '' }}" class="form-control retur-date-input" title="Tanggal Akhir">
            </div>

            <div class="retur-filter-actions">
                <button type="submit" class="retur-btn-filter">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    <span>Filter</span>
                </button>
                @if ($search || $supplierId || $barangId || $tindakan || ($status ?? '') || ($claimStatus ?? '') || $gudangId || $startDate || $endDate || $kategori)
                    <a href="{{ route('gudang.retur.index', ['view' => $viewType, 'per_page' => $perPage ?? 15]) }}" class="retur-btn-reset" title="Reset Semua Filter">
                        <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                        <span>Reset</span>
                    </a>
                @endif
            </div>
        </form>
    </div>

    @if ($viewType === 'item')
        {{-- MODE 1: BUKU REKAP RETUR PER ITEM --}}
        <div class="retur-table-scroll">
            <table class="retur-table">
                <thead>
                    <tr>
                        <th style="width: 45px; text-align: center;">No</th>
                        <th style="width: 150px;">Tgl &amp; No Retur</th>
                        <th style="min-width: 150px;">Supplier Mitra</th>
                        <th style="width: 130px;">Nomor Batch</th>
                        <th style="width: 110px;">Kode Barang</th>
                        <th style="min-width: 180px;">Nama Barang</th>
                        <th style="width: 105px; text-align: right;">Qty Retur</th>
                        <th style="width: 70px;">Satuan</th>
                        <th style="width: 110px; text-align: right;">Harga Satuan</th>
                        <th style="width: 130px; text-align: right;">Total Nilai (Rp)</th>
                        <th style="width: 155px; text-align: center;">Tindakan &amp; Status</th>
                        <th style="min-width: 170px;">Alasan Cacat / Reject</th>
                        <th style="width: 90px; text-align: center;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($dataList as $index => $item)
                        @php
                            $hdr = $item->header;
                            $menuId = 'returItemActionMenu_' . ($item->returdtl_id ?? ($item->retur_id . '_' . $index));
                            $canVoid = $hdr
                                && $hdr->status_cd === 'COMPLETED'
                                && empty($hdr->hutang_id)
                                && strtoupper((string) ($hdr->refund_status ?? '')) !== 'SETTLED'
                                && Auth::user()?->canDeleteRetur();
                        @endphp
                        <tr>
                            <td style="text-align: center; color: #64748b; font-size: 0.8rem;">
                                {{ $dataList->firstItem() + $index }}
                            </td>
                            <td>
                                <a href="{{ route('gudang.retur.show', $item->retur_id) }}" class="retur-no-link">
                                    {{ $hdr?->retur_no ?? '-' }}
                                </a>
                                <div class="retur-sub-meta">
                                    {{ $hdr?->retur_tgl ? $hdr->retur_tgl->format('d/m/Y') : '-' }}
                                </div>
                            </td>
                            <td>
                                <div style="font-weight: 600; color: #0f172a; font-size: 0.85rem;">
                                    {{ $hdr?->supplier?->supplier_nm ?? '-' }}
                                </div>
                                <div class="retur-sub-meta">
                                    {{ $hdr?->gudang?->gudang_nm ?? '-' }}
                                </div>
                            </td>
                            <td>
                                <div style="display: flex; align-items: center; gap: 0.35rem; flex-wrap: wrap;">
                                    <span class="retur-batch-pill">{{ $item->batch_no }}</span>
                                    @if (!empty($item->grade_cd))
                                        <span class="retur-badge retur-badge-neutral" style="font-weight: 700; color: #0f172a; border: 1px solid #cbd5e1;">
                                            Grade {{ $item->grade_cd }}
                                        </span>
                                    @endif
                                </div>
                            </td>
                            <td style="font-family: monospace; font-size: 0.8rem; color: #64748b;">
                                {{ $item->barang?->barang_cd ?? '-' }}
                            </td>
                            <td>
                                <strong style="color: #0f172a; font-size: 0.85rem;">
                                    {{ $item->barang?->barang_nm ?? '-' }}
                                </strong>
                                @if ($item->barang?->jenisBarang)
                                    <div class="retur-sub-meta">
                                        {{ $item->barang->jenisBarang->jenis_barang_nm }}
                                    </div>
                                @endif
                            </td>
                            <td class="retur-qty-val">
                                {{ number_format((float) $item->retur_qty, 2, ',', '.') }}
                            </td>
                            <td style="font-size: 0.8rem; color: #475569;">
                                {{ $item->barang?->satuanDasar?->satuan_nm ?? '-' }}
                            </td>
                            <td class="retur-money-muted">
                                Rp {{ number_format((float) $item->harga_satuan, 0, ',', '.') }}
                            </td>
                            <td class="retur-money-val">
                                Rp {{ number_format((float) $item->subtotal_nominal, 0, ',', '.') }}
                            </td>
                            <td style="text-align: center;">
                                <div style="display: flex; flex-direction: column; align-items: center; gap: 0.25rem;">
                                    @if ($hdr?->tindakan_cd === 'REPLACE')
                                        <span class="retur-badge retur-badge-neutral">Kirim Ulang</span>
                                    @elseif ($hdr?->tindakan_cd === 'REFUND_TUNAI')
                                        <span class="retur-badge retur-badge-neutral">Refund Tunai</span>
                                    @else
                                        <span class="retur-badge retur-badge-neutral">Potong Hutang</span>
                                    @endif

                                    @if ($hdr?->status_cd === 'CANCELLED')
                                        <span class="retur-badge retur-badge-cancelled">CANCELLED</span>
                                    @else
                                        <span class="retur-badge retur-badge-completed">COMPLETED</span>
                                    @endif

                                    @if ($hdr?->tindakan_cd === 'CREDIT_NOTE' && $hdr?->status_cd !== 'CANCELLED')
                                        @if (!empty($hdr->hutang_id))
                                            <a href="{{ route('keuangan.hutang.show', $hdr->hutang_id) }}" class="retur-hutang-link">
                                                Sudah Potong Hutang
                                            </a>
                                        @else
                                            @php
                                                $agingBase = $hdr->retur_tgl ?? $hdr->created_at;
                                                $agingDays = $agingBase ? max(0, (int) \Carbon\Carbon::parse($agingBase)->startOfDay()->diffInDays(now()->startOfDay(), false)) : 0;
                                            @endphp
                                            <span class="retur-badge retur-badge-pending">Belum Diklaim</span>
                                            <span class="retur-badge retur-badge-aging">Menunggu {{ $agingDays }} hari</span>
                                        @endif
                                    @elseif ($hdr?->tindakan_cd === 'REFUND_TUNAI' && $hdr?->status_cd !== 'CANCELLED')
                                        @if (strtoupper((string) ($hdr->refund_status ?? 'PENDING')) === 'SETTLED')
                                            <span class="retur-badge retur-badge-completed">Refund Lunas</span>
                                        @else
                                            @php
                                                $agingBase = $hdr->retur_tgl ?? $hdr->created_at;
                                                $agingDays = $agingBase ? max(0, (int) \Carbon\Carbon::parse($agingBase)->startOfDay()->diffInDays(now()->startOfDay(), false)) : 0;
                                            @endphp
                                            <span class="retur-badge retur-badge-pending">Menunggu Refund</span>
                                            <span class="retur-badge retur-badge-aging">Menunggu {{ $agingDays }} hari</span>
                                        @endif
                                    @elseif ($hdr?->tindakan_cd === 'REPLACE' && $hdr?->status_cd !== 'CANCELLED')
                                        @php
                                            $repStatus = strtoupper((string) ($hdr->replace_status ?? 'OPEN'));
                                            $repLabel = match ($repStatus) {
                                                'COMPLETED' => 'Pengganti Lengkap',
                                                'PARTIAL'   => 'Pengganti Sebagian',
                                                default     => 'Menunggu Pengganti',
                                            };
                                            $repClass = $repStatus === 'COMPLETED' ? 'retur-badge-completed' : 'retur-badge-pending';
                                        @endphp
                                        <span class="retur-badge {{ $repClass }}">{{ $repLabel }}</span>
                                    @endif
                                </div>
                            </td>
                            <td>
                                @if ($item->alasan_reject)
                                    <div style="color: #0f172a; font-weight: 600; font-size: 0.775rem;">
                                        {{ $item->alasan_reject }}
                                    </div>
                                @endif
                                @if ($item->catatan_txt)
                                    <div class="retur-sub-meta">
                                        {{ $item->catatan_txt }}
                                    </div>
                                @endif
                            </td>
                            <td style="text-align: center;">
                                <button type="button" class="btn-action-trigger" onclick="toggleSmartActionDropdown(this, event, '{{ $menuId }}')">
                                    <span>Aksi</span>
                                    <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                </button>
                                <div id="{{ $menuId }}" class="action-dropdown-menu">
                                    <a href="{{ route('gudang.retur.show', $item->retur_id) }}" class="action-dropdown-item">
                                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                        <span>Lihat Detail</span>
                                    </a>
                                    <a href="{{ route('gudang.retur.berita_acara', $item->retur_id) }}" class="action-dropdown-item">
                                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                                        <span>Cetak Berita Acara</span>
                                    </a>
                                    @if ($canVoid)
                                        <div class="action-dropdown-divider"></div>
                                        <button type="button" class="action-dropdown-item danger-item" onclick="openVoidReturModal({{ $hdr->retur_id }}, '{{ e($hdr->retur_no) }}')">
                                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                            <span>Batalkan / Void Retur</span>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="13" class="retur-empty-state">
                                <svg width="36" height="36" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="color: #cbd5e1;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                                <div class="retur-empty-title">Tidak ada item retur yang sesuai dengan filter</div>
                                <p class="retur-empty-desc">
                                    Silakan ubah kata kunci pencarian, filter barang, atau reset pilihan tanggal.
                                </p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @else
        {{-- MODE 2: DAFTAR DOKUMEN SURAT JALAN RETUR (HEADER VIEW) --}}
        <div class="retur-table-scroll">
            <table class="retur-table">
                <thead>
                    <tr>
                        <th style="width: 150px;">No Retur &amp; Tgl</th>
                        <th style="min-width: 170px;">Supplier Mitra</th>
                        <th style="width: 130px;">Gudang Asal</th>
                        <th style="width: 150px;">Referensi Dokumen</th>
                        <th style="min-width: 240px;">Item Barang &amp; Batch</th>
                        <th style="width: 165px; text-align: center;">Tindakan &amp; Status</th>
                        <th style="width: 130px; text-align: right;">Total Nilai</th>
                        <th style="width: 90px; text-align: center;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($dataList as $retur)
                        @php
                            $menuId = 'returHdrActionMenu_' . $retur->retur_id;
                            $canVoid = $retur->status_cd === 'COMPLETED'
                                && empty($retur->hutang_id)
                                && strtoupper((string) ($retur->refund_status ?? '')) !== 'SETTLED'
                                && Auth::user()?->canDeleteRetur();
                        @endphp
                        <tr>
                            <td>
                                <a href="{{ route('gudang.retur.show', $retur->retur_id) }}" class="retur-no-link">
                                    {{ $retur->retur_no }}
                                </a>
                                <div class="retur-sub-meta">
                                    {{ $retur->retur_tgl ? $retur->retur_tgl->format('d/m/Y') : '-' }}
                                </div>
                            </td>
                            <td>
                                <div style="font-weight: 600; color: #0f172a; font-size: 0.85rem;">
                                    {{ $retur->supplier?->supplier_nm ?? '-' }}
                                </div>
                                <div class="retur-sub-meta">
                                    {{ $retur->supplier?->supplier_cd ?? '' }}
                                </div>
                            </td>
                            <td>
                                <span class="retur-badge retur-badge-neutral">
                                    {{ $retur->gudang?->gudang_nm ?? '-' }}
                                </span>
                            </td>
                            <td>
                                @if ($retur->po)
                                    <a href="{{ route('gudang.po.show', $retur->po_id) }}" style="font-size: 0.8rem; font-weight: 600; color: #0f172a; text-decoration: none;">
                                        PO: {{ $retur->po->po_no }}
                                    </a>
                                @else
                                    <span class="retur-badge retur-badge-neutral">Non-PO (Bebas)</span>
                                @endif
                                @if ($retur->suratjalan_supplier_no)
                                    <div class="retur-sub-meta">
                                        SJ: {{ $retur->suratjalan_supplier_no }}
                                    </div>
                                @endif
                            </td>
                            <td>
                                <div style="display: flex; flex-direction: column; gap: 4px;">
                                    @foreach ($retur->details as $dtl)
                                        <div class="retur-header-item-box">
                                            <strong>{{ $dtl->barang?->barang_nm ?? '-' }}</strong>:
                                            <span style="color: #0f172a; font-weight: 700; font-family: monospace;">{{ number_format((float) $dtl->retur_qty, 2) }} {{ $dtl->barang?->satuanDasar?->satuan_nm }}</span>
                                            <span style="font-size: 0.725rem; color: #64748b;">(Batch: {{ $dtl->batch_no }})</span>
                                            @if (!empty($dtl->grade_cd))
                                                <span class="retur-badge retur-badge-neutral" style="font-size: 0.675rem; font-weight: 700; color: #0f172a; border: 1px solid #cbd5e1; padding: 1px 6px;">
                                                    Grade {{ $dtl->grade_cd }}
                                                </span>
                                            @endif
                                            @if ($dtl->alasan_reject)
                                                <div style="font-size: 0.7rem; color: #475569; font-style: italic;">
                                                    {{ $dtl->alasan_reject }}
                                                </div>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            </td>
                            <td style="text-align: center;">
                                <div style="display: flex; flex-direction: column; align-items: center; gap: 0.25rem;">
                                    @if ($retur->tindakan_cd === 'REPLACE')
                                        <span class="retur-badge retur-badge-neutral">Ganti Barang Baru</span>
                                    @elseif ($retur->tindakan_cd === 'REFUND_TUNAI')
                                        <span class="retur-badge retur-badge-neutral">Refund Tunai</span>
                                    @else
                                        <span class="retur-badge retur-badge-neutral">Potong Tagihan</span>
                                    @endif

                                    @if ($retur->status_cd === 'CANCELLED')
                                        <span class="retur-badge retur-badge-cancelled">CANCELLED</span>
                                    @else
                                        <span class="retur-badge retur-badge-completed">COMPLETED</span>
                                    @endif

                                    @if ($retur->tindakan_cd === 'CREDIT_NOTE' && $retur->status_cd !== 'CANCELLED')
                                        @if (!empty($retur->hutang_id))
                                            <a href="{{ route('keuangan.hutang.show', $retur->hutang_id) }}" class="retur-hutang-link">
                                                Sudah Potong Hutang
                                            </a>
                                        @else
                                            @php
                                                $agingBase = $retur->retur_tgl ?? $retur->created_at;
                                                $agingDays = $agingBase ? max(0, (int) \Carbon\Carbon::parse($agingBase)->startOfDay()->diffInDays(now()->startOfDay(), false)) : 0;
                                            @endphp
                                            <span class="retur-badge retur-badge-pending">Belum Diklaim</span>
                                            <span class="retur-badge retur-badge-aging">Menunggu {{ $agingDays }} hari</span>
                                        @endif
                                    @elseif ($retur->tindakan_cd === 'REFUND_TUNAI' && $retur->status_cd !== 'CANCELLED')
                                        @if (strtoupper((string) ($retur->refund_status ?? 'PENDING')) === 'SETTLED')
                                            <span class="retur-badge retur-badge-completed">Refund Lunas</span>
                                        @else
                                            @php
                                                $agingBase = $retur->retur_tgl ?? $retur->created_at;
                                                $agingDays = $agingBase ? max(0, (int) \Carbon\Carbon::parse($agingBase)->startOfDay()->diffInDays(now()->startOfDay(), false)) : 0;
                                            @endphp
                                            <span class="retur-badge retur-badge-pending">Menunggu Refund</span>
                                            <span class="retur-badge retur-badge-aging">Menunggu {{ $agingDays }} hari</span>
                                        @endif
                                    @elseif ($retur->tindakan_cd === 'REPLACE' && $retur->status_cd !== 'CANCELLED')
                                        @php
                                            $repStatus = strtoupper((string) ($retur->replace_status ?? 'OPEN'));
                                            $repLabel = match ($repStatus) {
                                                'COMPLETED' => 'Pengganti Lengkap',
                                                'PARTIAL'   => 'Pengganti Sebagian',
                                                default     => 'Menunggu Pengganti',
                                            };
                                            $repClass = $repStatus === 'COMPLETED' ? 'retur-badge-completed' : 'retur-badge-pending';
                                        @endphp
                                        <span class="retur-badge {{ $repClass }}">{{ $repLabel }}</span>
                                    @endif
                                </div>
                            </td>
                            <td class="retur-money-val">
                                Rp {{ number_format((float) $retur->total_nominal, 0, ',', '.') }}
                            </td>
                            <td style="text-align: center;">
                                <button type="button" class="btn-action-trigger" onclick="toggleSmartActionDropdown(this, event, '{{ $menuId }}')">
                                    <span>Aksi</span>
                                    <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                </button>
                                <div id="{{ $menuId }}" class="action-dropdown-menu">
                                    <a href="{{ route('gudang.retur.show', $retur->retur_id) }}" class="action-dropdown-item">
                                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                        <span>Lihat Detail</span>
                                    </a>
                                    <a href="{{ route('gudang.retur.berita_acara', $retur->retur_id) }}" class="action-dropdown-item">
                                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                                        <span>Cetak Berita Acara</span>
                                    </a>
                                    @if ($canVoid)
                                        <div class="action-dropdown-divider"></div>
                                        <button type="button" class="action-dropdown-item danger-item" onclick="openVoidReturModal({{ $retur->retur_id }}, '{{ e($retur->retur_no) }}')">
                                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                            <span>Batalkan / Void Retur</span>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="retur-empty-state">
                                <svg width="36" height="36" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="color: #cbd5e1;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                                <div class="retur-empty-title">Belum ada dokumen retur pembelian yang tercatat</div>
                                <p class="retur-empty-desc">
                                    Barang cacat mutu yang dikembalikan ke supplier akan tercatat di sini beserta nomor surat jalan dan pemotongan stok otomatis.
                                </p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @endif

    @include('gudang.retur.partials.pagination-modern')
</div>

@include('gudang.retur.partials.modal-void-retur')
@endsection

@push('scripts')
    <script>
        window.returIndexConfig = {
            voidBaseUrl: "{{ url('/gudang/retur') }}"
        };
    </script>
    <script src="{{ asset('js/gudang/retur/retur-index.js') }}?v={{ file_exists(public_path('js/gudang/retur/retur-index.js')) ? filemtime(public_path('js/gudang/retur/retur-index.js')) : time() }}"></script>
@endpush

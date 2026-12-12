@extends('layouts.app')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/gudang/po/po-index.css') }}?v={{ file_exists(public_path('css/gudang/po/po-index.css')) ? filemtime(public_path('css/gudang/po/po-index.css')) : time() }}">
    <link rel="stylesheet" href="{{ asset('css/penjualan/so/so-index.css') }}?v={{ file_exists(public_path('css/penjualan/so/so-index.css')) ? filemtime(public_path('css/penjualan/so/so-index.css')) : time() }}">
@endpush

@section('content')
<div class="po-page-wrapper">

    {{-- 1. TOP HEADER SECTION (HARMONIZED WITH PO PEMBELIAN) --}}
    <div class="po-top-header">
        <div>
            <div class="po-header-kicker">Komersial &amp; Penjualan</div>
            <h1 class="po-header-title">Purchase Order (PO) Penjualan</h1>
            <p class="po-header-subtitle">
                Kelola pesanan penjualan produk hasil produksi (barang jadi &amp; setengah jadi) ke pelanggan dan mitra distributor.
            </p>
        </div>

        <div class="po-header-actions">
            <a href="{{ route('penjualan.so.export-excel', request()->query()) }}"
               class="btn-pill-outline"
               title="Export Data PO Penjualan ke Format Excel (.xlsx) sesuai filter aktif">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
                <span>Export Excel</span>
            </a>

            <a href="{{ route('penjualan.so.create') }}" class="btn-pill-dark">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
                </svg>
                <span>Buat PO Penjualan</span>
            </a>
        </div>
    </div>

    {{-- 2. METRICS CARDS (4 KOLOM MONOKROMATIK SLATE) --}}
    @php
        $currentStatus = $status ?? '';
    @endphp
    <div class="po-metrics-grid so-metrics-grid-4">
        {{-- Card 1: Semua PO --}}
        <div class="po-metric-card">
            <div class="po-metric-top">
                <div class="po-metric-header-left">
                    <span class="po-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                        </svg>
                    </span>
                    <span class="po-metric-label">Semua Dokumen PO</span>
                </div>
                <span class="po-metric-dots">&bull;&bull;&bull;</span>
            </div>
            <div class="po-metric-value">{{ number_format($statusCounts['all'] ?? 0) }}</div>
            <div class="po-metric-footer">Total transaksi pesanan penjualan aktif</div>
        </div>

        {{-- Card 2: Menunggu Pengiriman --}}
        <div class="po-metric-card">
            <div class="po-metric-top">
                <div class="po-metric-header-left">
                    <span class="po-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </span>
                    <span class="po-metric-label">Menunggu Kirim</span>
                </div>
                <span class="po-metric-dots">&bull;&bull;&bull;</span>
            </div>
            <div class="po-metric-value">{{ number_format($statusCounts['approved'] ?? 0) }}</div>
            <div class="po-metric-footer">PO disetujui &bull; Siap dijadwalkan kirim</div>
        </div>

        {{-- Card 3: Dalam Proses / Parsial --}}
        <div class="po-metric-card">
            <div class="po-metric-top">
                <div class="po-metric-header-left">
                    <span class="po-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 17a2 2 0 100-4 2 2 0 000 4zm10 0a2 2 0 100-4 2 2 0 000 4zM4 17h1m4 0h6m4 0h1m-1-4V6a1 1 0 00-1-1H4a1 1 0 00-1 1v7m14 0h3l2 3v1a1 1 0 01-1 1h-1m-17 0H3a1 1 0 01-1-1v-1l2-3h12"/>
                        </svg>
                    </span>
                    <span class="po-metric-label">Proses / Parsial</span>
                </div>
                <span class="po-metric-dots">&bull;&bull;&bull;</span>
            </div>
            <div class="po-metric-value">{{ number_format($statusCounts['partial'] ?? 0) }}</div>
            <div class="po-metric-footer">Sedang disiapkan / dikirim armada</div>
        </div>

        {{-- Card 4: Total Nilai Omzet --}}
        <div class="po-metric-card">
            <div class="po-metric-top">
                <div class="po-metric-header-left">
                    <span class="po-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </span>
                    <span class="po-metric-label">Total Nilai Omzet</span>
                </div>
                <span class="po-metric-dots">&bull;&bull;&bull;</span>
            </div>
            <div class="po-metric-value" style="font-size: 1.375rem;">Rp {{ number_format($statusCounts['total_omzet'] ?? 0, 0, ',', '.') }}</div>
            <div class="po-metric-footer">Akumulasi transaksi resmi disetujui</div>
        </div>
    </div>

    {{-- 3. MAIN DATA CARD (TABLE & CONTROLS) --}}
    <div class="po-main-card">
        {{-- Control Bar --}}
        <div class="po-control-bar">
            {{-- Tabs Status Row --}}
            <div class="po-tabs-row">
                <div class="po-status-pills">
                    <a href="{{ route('penjualan.so.index') }}"
                       class="po-status-tab {{ empty($currentStatus) ? 'active' : '' }}">
                        <span>Semua</span>
                        <span class="badge-count">{{ $statusCounts['all'] ?? 0 }}</span>
                    </a>
                    <a href="{{ route('penjualan.so.index', ['status' => 'PENDING_APPROVAL']) }}"
                       class="po-status-tab {{ $currentStatus === 'PENDING_APPROVAL' ? 'active' : '' }}">
                        <span>Menunggu Verifikasi</span>
                        <span class="badge-count">{{ $statusCounts['pending_approval'] ?? 0 }}</span>
                    </a>
                    @if(($statusCounts['revision'] ?? 0) > 0 || $currentStatus === 'REVISION')
                        <a href="{{ route('penjualan.so.index', ['status' => 'REVISION']) }}"
                           class="po-status-tab {{ $currentStatus === 'REVISION' ? 'active' : '' }}">
                            <span>Perlu Revisi</span>
                            <span class="badge-count">{{ $statusCounts['revision'] ?? 0 }}</span>
                        </a>
                    @endif
                    <a href="{{ route('penjualan.so.index', ['status' => 'APPROVED']) }}"
                       class="po-status-tab {{ $currentStatus === 'APPROVED' ? 'active' : '' }}">
                        <span>Disetujui</span>
                        <span class="badge-count">{{ $statusCounts['approved'] ?? 0 }}</span>
                    </a>
                    <a href="{{ route('penjualan.so.index', ['status' => 'PARTIAL']) }}"
                       class="po-status-tab {{ in_array($currentStatus, ['PROCESSING', 'PARTIAL']) ? 'active' : '' }}">
                        <span>Proses / Parsial</span>
                        <span class="badge-count">{{ $statusCounts['partial'] ?? 0 }}</span>
                    </a>
                    <a href="{{ route('penjualan.so.index', ['status' => 'COMPLETED']) }}"
                       class="po-status-tab {{ $currentStatus === 'COMPLETED' ? 'active' : '' }}">
                        <span>Selesai</span>
                        <span class="badge-count">{{ $statusCounts['completed'] ?? 0 }}</span>
                    </a>
                </div>
            </div>

            {{-- Filter Form Row --}}
            <form action="{{ route('penjualan.so.index') }}" method="GET" id="searchFilterForm" class="po-filter-form">
                <div class="po-search-wrapper">
                    <span class="po-search-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                    </span>
                    <input type="text"
                           name="search"
                           value="{{ $search ?? '' }}"
                           placeholder="Cari nomor SO, customer, atau nama barang..."
                           class="po-search-input">
                </div>

                <select name="status" class="po-select-control" onchange="document.getElementById('searchFilterForm').submit()">
                    <option value="">-- Semua Status --</option>
                    <option value="PENDING_APPROVAL" {{ ($currentStatus == 'PENDING_APPROVAL') ? 'selected' : '' }}>Menunggu Verifikasi Atasan</option>
                    <option value="REVISION" {{ ($currentStatus == 'REVISION') ? 'selected' : '' }}>Perlu Revisi</option>
                    <option value="APPROVED" {{ ($currentStatus == 'APPROVED') ? 'selected' : '' }}>Disetujui (Approved)</option>
                    <option value="REJECTED" {{ ($currentStatus == 'REJECTED') ? 'selected' : '' }}>Ditolak Atasan</option>
                    <option value="PROCESSING" {{ ($currentStatus == 'PROCESSING') ? 'selected' : '' }}>Diproses (Processing)</option>
                    <option value="PARTIAL" {{ ($currentStatus == 'PARTIAL') ? 'selected' : '' }}>Sebagian Terkirim</option>
                    <option value="COMPLETED" {{ ($currentStatus == 'COMPLETED') ? 'selected' : '' }}>Selesai (Completed)</option>
                    <option value="DRAFT" {{ ($currentStatus == 'DRAFT') ? 'selected' : '' }}>Draft</option>
                    <option value="CANCELLED" {{ ($currentStatus == 'CANCELLED') ? 'selected' : '' }}>Dibatalkan</option>
                </select>

                <button type="submit" class="btn-po-filter">Filter</button>

                @if(!empty($search) || !empty($currentStatus))
                    <a href="{{ route('penjualan.so.index') }}" class="btn-po-reset" title="Reset Semua Filter">Reset</a>
                @endif

                <div class="po-total-badge">
                    Total PO: <strong>{{ $orders->total() }}</strong> dokumen
                </div>
            </form>
        </div>

        {{-- TABEL DAFTAR TRANSAKSI PO PENJUALAN --}}
        <div style="overflow-x: auto;">
            <table style="width: 100%; border-collapse: collapse;">
                <thead>
                    <tr>
                        <th style="width: 45px; text-align: center;">No</th>
                        <th style="min-width: 165px; text-align: left;">Kode Pesanan</th>
                        <th style="min-width: 160px; text-align: left;">Dokumen Terkait</th>
                        <th style="min-width: 105px; text-align: left;">Tanggal</th>
                        <th style="min-width: 195px; text-align: left;">Pelanggan / Customer</th>
                        <th style="min-width: 155px; text-align: left;" title="Realisasi pengeluaran fisik barang dari Gudang FG berdasarkan Surat Jalan">Status Pengiriman</th>
                        <th style="min-width: 130px; text-align: right;">Total Tagihan</th>
                        <th style="width: 100px; text-align: right;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($orders as $index => $so)
                        @php
                            $itemCount = $so->details->count();
                            $totalPesanQty = (float) $so->details->sum('pesan_qty');
                            $totalKirimQty = (float) $so->details->sum('kirim_qty');
                            $totalQty = $totalPesanQty;
                            $kirimPct = $totalPesanQty > 0 ? min(100, round(($totalKirimQty / $totalPesanQty) * 100)) : 0;
                            $statusCd = $so->status_cd;

                            $validSjs = $so->pengeluaran ? $so->pengeluaran->where('status_cd', '!=', 'BATAL') : collect();
                            $activeSjItem = $validSjs->first();
                            $validFakturs = \App\Models\Penjualan\DatFakturHdr::where('so_id', $so->so_id)->where('deleted_st', false)->where('status_pembayaran', '!=', 'BATAL')->get();
                            $activeFaktur = $validFakturs->first();
                        @endphp
                        <tr>
                            <td style="text-align: center; color: #64748b; font-size: 0.85rem;">
                                {{ $orders->firstItem() + $index }}
                            </td>
                            <td>
                                <div style="display: flex; align-items: center; gap: 0.45rem;">
                                    <button type="button"
                                            onclick="toggleSoRow('row-items-{{ $so->so_id }}', this)"
                                            title="Intip rincian produk"
                                            style="background: #f1f5f9; border: 1px solid #cbd5e1; border-radius: 4px; width: 22px; height: 22px; display: inline-flex; align-items: center; justify-content: center; cursor: pointer; color: #475569; padding: 0; flex-shrink: 0;">
                                        <svg class="chevron-icon" width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="transition: transform 0.15s ease;">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/>
                                        </svg>
                                    </button>
                                    <div>
                                        <a href="{{ route('penjualan.so.show', $so->so_id) }}" class="po-table-no">
                                            {{ $so->so_no }}
                                        </a>
                                        <span class="po-table-subtext" style="display: block;">
                                            {{ $itemCount }} item &bull; {{ number_format($totalQty, 0) }} unit
                                        </span>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div style="font-size: 0.775rem; line-height: 1.5; color: #334155;">
                                    @php
                                        $displayFaktur = $activeFaktur ?? $validFakturs->first();
                                        $displayFakturNo = $displayFaktur ? preg_replace('/-\d+$/', '', $displayFaktur->faktur_no) : ($so->faktur_no ? preg_replace('/-\d+$/', '', $so->faktur_no) : null);
                                    @endphp
                                    @if($displayFakturNo)
                                        <div><span style="color: #64748b; font-size: 0.7rem;">Faktur:</span> <strong style="color: #0f172a; font-family: monospace;">{{ $displayFakturNo }}</strong></div>
                                    @endif

                                    @if($validSjs->count() > 1)
                                        <div style="margin-top: 2px;">
                                            <span style="color: #64748b; font-size: 0.7rem; font-weight: 700;">SJ ({{ $validSjs->count() }}x):</span>
                                            @foreach($validSjs as $vsj)
                                                <div style="font-family: monospace; color: #334155; font-size: 0.75rem;">
                                                    &bull; {{ $vsj->pengeluaran_no }} ({{ number_format($vsj->total_qty, 0) }} ctn)
                                                </div>
                                            @endforeach
                                        </div>
                                    @elseif($activeSjItem)
                                        <div><span style="color: #64748b; font-size: 0.7rem;">SJ:</span> <span style="font-family: monospace;">{{ $activeSjItem->pengeluaran_no }}</span></div>
                                    @elseif($so->surat_jalan_no)
                                        <div style="color: #64748b;"><span style="color: #94a3b8; font-size: 0.7rem;">SJ PO:</span> <span style="font-family: monospace;">{{ $so->surat_jalan_no }}</span></div>
                                    @endif

                                    @if($so->customer_po_no)
                                        <div style="color: #64748b; font-size: 0.725rem; margin-top: 1px;"><span style="color: #94a3b8;">Ref PO:</span> {{ $so->customer_po_no }}</div>
                                    @endif

                                    @if($validFakturs->isEmpty() && !$so->faktur_no && $validSjs->isEmpty() && !$so->surat_jalan_no && !$so->customer_po_no)
                                        <span style="color: #94a3b8; font-style: italic;">-</span>
                                    @endif
                                </div>
                            </td>
                            <td>
                                <div class="po-table-date">
                                    {{ \Carbon\Carbon::parse($so->so_tgl)->format('d/m/Y') }}
                                </div>
                                @if ($so->tgl_kirim_estimasi)
                                    <span class="po-table-eta">
                                        Kirim: {{ \Carbon\Carbon::parse($so->tgl_kirim_estimasi)->format('d/m/Y') }}
                                    </span>
                                @endif
                            </td>
                            <td>
                                <strong style="color: #0f172a; font-size: 0.875rem;">{{ $so->customer?->customer_nm ?? '-' }}</strong>
                                <div class="po-table-subtext" style="display: flex; align-items: center; gap: 0.35rem; flex-wrap: wrap; margin-top: 2px;">
                                    @if($so->customer?->customer_cd)
                                        <span style="color: #475569; font-weight: 600;">{{ $so->customer->customer_cd }}</span>
                                        <span>&bull;</span>
                                    @endif
                                    @php
                                        $cKlas = $so->customer?->klasifikasi;
                                        $cLbl = match($cKlas) { 'IFM' => 'IFM', 'IDM' => 'IDM', 'MIDI_ALFA', 'IDM_ALFA' => 'Midi/Alfa', default => 'Manual' };
                                    @endphp
                                    @if($cKlas)
                                        <span>{{ $cLbl }}</span>
                                        <span>&bull;</span>
                                    @endif
                                    @if($so->top_txt ?: $so->customer?->top_txt)
                                        <span>TOP: {{ $so->top_txt ?: $so->customer?->top_txt }}</span>
                                    @endif
                                </div>
                            </td>
                            <td>
                                <div style="display: flex; flex-direction: column; gap: 0.25rem;">
                                    <div>
                                        @if ($statusCd == 'COMPLETED' || $kirimPct >= 100)
                                            <span class="po-status-indicator po-status-completed">
                                                <span class="po-status-dot"></span>
                                                <span>Terkirim (100%)</span>
                                            </span>
                                        @elseif ($statusCd == 'PARTIAL' || ($totalKirimQty > 0 && $kirimPct < 100))
                                            <span class="po-status-indicator po-status-pending-approval">
                                                <span class="po-status-dot"></span>
                                                <span>Kirim {{ $kirimPct }}% ({{ number_format($totalKirimQty, 0) }}/{{ number_format($totalPesanQty, 0) }})</span>
                                            </span>
                                        @elseif ($statusCd == 'PROCESSING')
                                            <span class="po-status-indicator po-status-partial">
                                                <span class="po-status-dot"></span>
                                                <span>Diproses (0%)</span>
                                            </span>
                                        @elseif ($statusCd == 'PENDING_APPROVAL')
                                            <span class="po-status-indicator po-status-partial">
                                                <span class="po-status-dot"></span>
                                                <span>Menunggu Verifikasi</span>
                                            </span>
                                        @elseif ($statusCd == 'REVISION')
                                            <span class="po-status-indicator po-status-partial" style="background: #fff7ed; color: #c2410c;">
                                                <span class="po-status-dot" style="background: #ea580c;"></span>
                                                <span>Perlu Revisi</span>
                                            </span>
                                        @elseif ($statusCd == 'REJECTED')
                                            <span class="po-status-indicator po-status-cancelled">
                                                <span class="po-status-dot"></span>
                                                <span>Ditolak Atasan</span>
                                            </span>
                                        @elseif ($statusCd == 'APPROVED')
                                            <span class="po-status-indicator po-status-approved">
                                                <span class="po-status-dot"></span>
                                                <span>Disetujui (Siap Kirim)</span>
                                            </span>
                                        @elseif ($statusCd == 'DRAFT')
                                            <span class="po-status-indicator po-status-draft">
                                                <span class="po-status-dot"></span>
                                                <span>Draft</span>
                                            </span>
                                        @else
                                            <span class="po-status-indicator po-status-cancelled">
                                                <span class="po-status-dot"></span>
                                                <span>Dibatalkan</span>
                                            </span>
                                        @endif
                                    </div>
                                    <div class="po-progress-track" title="{{ $kirimPct }}% terkirim">
                                        <div class="po-progress-bar {{ $kirimPct >= 100 ? 'is-completed' : '' }}" style="width: {{ $kirimPct }}%;"></div>
                                    </div>
                                </div>
                            </td>
                            <td style="text-align: right; vertical-align: middle;">
                                <div class="po-nominal-value" style="white-space: nowrap;">
                                    Rp {{ number_format((float) $so->total_tagihan, 0, ',', '.') }}
                                </div>
                            </td>
                            <td style="text-align: right; vertical-align: middle;">
                                @php
                                    $soMenuId = 'soMenu_' . $so->so_id;
                                @endphp
                                <button type="button"
                                        class="btn-action-trigger"
                                        onclick="toggleSmartActionDropdown(this, event, '{{ $soMenuId }}')"
                                        title="Pilihan Aksi SO">
                                    <span>Aksi</span>
                                    <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                </button>
                                <div id="{{ $soMenuId }}" class="action-dropdown-menu">
                                    <a href="{{ route('penjualan.so.show', $so->so_id) }}" class="action-dropdown-item">
                                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                        <span>Lihat Detail</span>
                                    </a>

                                    @if ($validSjs->count() > 1)
                                        <div class="action-dropdown-divider"></div>
                                        <div style="padding: 4px 12px; font-size: 0.7rem; font-weight: 700; color: #64748b; text-transform: uppercase;">
                                            Surat Jalan ({{ $validSjs->count() }}x):
                                        </div>
                                        @foreach($validSjs as $sIdx => $vsj)
                                            <a href="{{ route('penjualan.pengeluaran.export-pdf', $vsj->pengeluaran_id) }}" target="_blank" class="action-dropdown-item" style="font-size: 0.775rem;">
                                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4"/></svg>
                                                <span>Cetak SJ #{{ $sIdx + 1 }}: {{ $vsj->pengeluaran_no }}</span>
                                            </a>
                                        @endforeach

                                        @php
                                            $fakturToPrint = $activeFaktur ?? $validFakturs->first();
                                        @endphp
                                        @if ($fakturToPrint)
                                            <div class="action-dropdown-divider"></div>
                                            <a href="{{ route('penjualan.faktur.export-pdf', $fakturToPrint->faktur_id) }}" target="_blank" class="action-dropdown-item" style="font-weight: 700; color: #0f172a;">
                                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                                                <span>Cetak Faktur (PDF)</span>
                                            </a>
                                        @endif
                                    @elseif ($activeSjItem)
                                        <a href="{{ route('penjualan.pengeluaran.export-pdf', $activeSjItem->pengeluaran_id) }}" target="_blank" class="action-dropdown-item">
                                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4"/></svg>
                                            <span>Cetak Surat Jalan (PDF)</span>
                                        </a>

                                        @if ($activeFaktur)
                                            <a href="{{ route('penjualan.faktur.export-pdf', $activeFaktur->faktur_id) }}" target="_blank" class="action-dropdown-item" style="font-weight: 700; color: #0f172a;">
                                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                                                <span>Cetak Faktur (PDF)</span>
                                            </a>
                                        @else
                                            <div class="action-dropdown-divider"></div>
                                            <a href="{{ route('penjualan.faktur.create', ['pengeluaran_id' => $activeSjItem->pengeluaran_id]) }}" class="action-dropdown-item" style="font-weight: 700; color: #0f172a;">
                                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                                                <span>+ Terbitkan Faktur Penjualan</span>
                                            </a>
                                        @endif
                                    @elseif (in_array($so->status_cd, ['APPROVED', 'PROCESSING', 'PARTIAL']))
                                        <a href="{{ route('penjualan.so.export-surat-jalan', $so->so_id) }}" target="_blank" class="action-dropdown-item" style="color: #64748b;">
                                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                            <span>Draf SJ (PDF)</span>
                                        </a>
                                    @endif

                                    @if(!in_array($so->status_cd, ['COMPLETED', 'CANCELLED', 'REJECTED']))
                                        <div class="action-dropdown-divider"></div>
                                        <a href="{{ route('penjualan.so.edit', $so->so_id) }}" class="action-dropdown-item">
                                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                            <span>Edit Pesanan</span>
                                        </a>

                                        <button type="button"
                                                class="action-dropdown-item danger-item"
                                                onclick="openCancelSoModal({{ $so->so_id }}, '{{ $so->so_no }}')">
                                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                            <span>Batalkan PO</span>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>

                        {{-- EXPANDABLE SUB-ROW: RINCIAN ITEM BARANG --}}
                        <tr id="row-items-{{ $so->so_id }}" style="display: none; background: #f8fafc;">
                            <td colspan="8" style="padding: 0.75rem 1.25rem; border-bottom: 2px solid #e2e8f0;">
                                <div class="so-subrow-box">
                                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.6rem; flex-wrap: wrap; gap: 0.5rem;">
                                        <strong style="font-size: 0.825rem; color: #0f172a;">
                                            Rincian Produk Pesanan ({{ $so->so_no }}):
                                        </strong>
                                        <div style="display: flex; gap: 0.5rem; align-items: center; flex-wrap: wrap;">
                                            @if ($activeFaktur)
                                                <a href="{{ route('penjualan.faktur.export-pdf', $activeFaktur->faktur_id) }}" target="_blank" class="so-subrow-link">
                                                    Export Faktur (PDF)
                                                </a>
                                            @elseif ($activeSjItem)
                                                <a href="{{ route('penjualan.faktur.create', ['pengeluaran_id' => $activeSjItem->pengeluaran_id]) }}" class="so-subrow-link">
                                                    + Terbitkan Faktur
                                                </a>
                                            @endif
                                            @php
                                                $subrowSjRoute = $activeSjItem
                                                    ? route('penjualan.pengeluaran.export-pdf', $activeSjItem->pengeluaran_id)
                                                    : route('penjualan.so.export-surat-jalan', $so->so_id);
                                            @endphp
                                            <a href="{{ $subrowSjRoute }}" target="_blank" class="so-subrow-link">
                                                Export Surat Jalan (PDF)
                                            </a>
                                            <a href="{{ route('penjualan.so.show', $so->so_id) }}" class="so-subrow-link">
                                                Buka detail penuh &rarr;
                                            </a>
                                        </div>
                                    </div>
                                    <table style="width: 100%; border-collapse: collapse; font-size: 0.8rem;">
                                        <thead>
                                            <tr style="border-bottom: 1px solid #e2e8f0; background: #f8fafc;">
                                                <th style="padding: 0.45rem 0.6rem; text-align: left;">Jenis</th>
                                                <th style="padding: 0.45rem 0.6rem; text-align: left;">Nama Barang</th>
                                                <th style="padding: 0.45rem 0.6rem; text-align: left;">Kode Barang</th>
                                                <th style="padding: 0.45rem 0.6rem; text-align: right;">Qty Pesan</th>
                                                <th style="padding: 0.45rem 0.6rem; text-align: left;">Satuan</th>
                                                <th style="padding: 0.45rem 0.6rem; text-align: right;">@Harga Satuan</th>
                                                <th style="padding: 0.45rem 0.6rem; text-align: right;">Diskon</th>
                                                <th style="padding: 0.45rem 0.6rem; text-align: right;">Potongan</th>
                                                <th style="padding: 0.45rem 0.6rem; text-align: center;">PPN</th>
                                                <th style="padding: 0.45rem 0.6rem; text-align: right;">Total Harga</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($so->details as $item)
                                                <tr style="border-bottom: 1px solid #f1f5f9;">
                                                    <td style="padding: 0.45rem 0.6rem; color: #475569;">
                                                        <span class="po-tax-capsule">
                                                            {{ $item->barang?->jenisBarang?->jenis_barang_nm ?? ($item->barang?->jenis_barang_cd ?? 'FG') }}
                                                        </span>
                                                    </td>
                                                    <td style="padding: 0.45rem 0.6rem;">
                                                        <strong style="color: #0f172a;">{{ $item->barang?->barang_nm }}</strong>
                                                    </td>
                                                    <td style="padding: 0.45rem 0.6rem; font-family: monospace; color: #64748b;">
                                                        {{ $item->barang?->barang_cd }}
                                                    </td>
                                                    <td style="padding: 0.45rem 0.6rem; text-align: right; font-weight: 700; color: #0f172a;">
                                                        {{ number_format((float) $item->pesan_qty, 0) }}
                                                    </td>
                                                    <td style="padding: 0.45rem 0.6rem; color: #475569;">
                                                        {{ $item->satuan ?: ($item->barang?->satuanDasar?->satuan_nm ?? ($item->barang?->satuanDasar?->satuan_cd ?? '-')) }}
                                                    </td>
                                                    <td style="padding: 0.45rem 0.6rem; text-align: right; color: #475569; font-family: monospace;">
                                                        Rp {{ number_format((float) $item->harga_satuan, 0, ',', '.') }}
                                                    </td>
                                                    <td style="padding: 0.45rem 0.6rem; text-align: right; color: {{ (float) $item->diskon_persen > 0 ? '#d97706' : '#94a3b8' }};">
                                                        {{ (float) $item->diskon_persen > 0 ? number_format($item->diskon_persen, 1) . '%' : '-' }}
                                                    </td>
                                                    <td style="padding: 0.45rem 0.6rem; text-align: right; color: {{ (float) $item->potongan_nominal > 0 ? '#dc2626' : '#94a3b8' }};">
                                                        {{ (float) $item->potongan_nominal > 0 ? 'Rp ' . number_format($item->potongan_nominal, 0, ',', '.') : '-' }}
                                                    </td>
                                                    <td style="padding: 0.45rem 0.6rem; text-align: center;">
                                                        @if($item->ppn_tipe === 'PPN_11')
                                                            <span class="po-tax-capsule" style="color: #0f172a;">PPN 11%</span>
                                                        @else
                                                            <span class="po-tax-capsule">Non PPN</span>
                                                        @endif
                                                    </td>
                                                    <td style="padding: 0.45rem 0.6rem; text-align: right; font-weight: 700; color: #0f172a; font-family: monospace;">
                                                        Rp {{ number_format((float) $item->subtotal_tagihan, 0, ',', '.') }}
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" style="text-align: center; padding: 3rem 1rem; color: #94a3b8;">
                                Belum ada dokumen PO Penjualan. Klik tombol <strong>"Buat PO Penjualan"</strong> di atas.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- PAGINATION MONOKROMATIK (HARMONIZED WITH PO PEMBELIAN) --}}
        @if ($orders->total() > 0)
            <div class="po-pagination-container">
                <div class="po-pagination-info">
                    <span>
                        Menampilkan <strong>{{ $orders->firstItem() ?? 0 }}</strong> &ndash; <strong>{{ $orders->lastItem() ?? 0 }}</strong> dari <strong>{{ number_format($orders->total(), 0, ',', '.') }}</strong> dokumen
                    </span>
                </div>

                @if ($orders->hasPages())
                    <div class="po-pagination-nav">
                        @if ($orders->onFirstPage())
                            <span class="po-page-btn disabled" aria-disabled="true">
                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                                <span>Prev</span>
                            </span>
                        @else
                            <a href="{{ $orders->appends(request()->query())->previousPageUrl() }}" class="po-page-btn" rel="prev">
                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                                <span>Prev</span>
                            </a>
                        @endif

                        <div class="po-page-numbers">
                            @php
                                $currentPage = $orders->currentPage();
                                $lastPage = $orders->lastPage();
                                $start = max(1, $currentPage - 1);
                                $end = min($lastPage, $currentPage + 1);
                                if ($currentPage <= 2) { $end = min($lastPage, 4); }
                                if ($currentPage >= $lastPage - 1) { $start = max(1, $lastPage - 3); }
                            @endphp

                            @if ($start > 1)
                                <a href="{{ $orders->appends(request()->query())->url(1) }}" class="po-page-number">1</a>
                                @if ($start > 2)
                                    <span class="po-page-dots">&hellip;</span>
                                @endif
                            @endif

                            @for ($page = $start; $page <= $end; $page++)
                                @if ($page == $currentPage)
                                    <span class="po-page-number active">{{ $page }}</span>
                                @else
                                    <a href="{{ $orders->appends(request()->query())->url($page) }}" class="po-page-number">{{ $page }}</a>
                                @endif
                            @endfor

                            @if ($end < $lastPage)
                                @if ($end < $lastPage - 1)
                                    <span class="po-page-dots">&hellip;</span>
                                @endif
                                <a href="{{ $orders->appends(request()->query())->url($lastPage) }}" class="po-page-number">{{ $lastPage }}</a>
                            @endif
                        </div>

                        @if ($orders->hasMorePages())
                            <a href="{{ $orders->appends(request()->query())->nextPageUrl() }}" class="po-page-btn" rel="next">
                                <span>Next</span>
                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                            </a>
                        @else
                            <span class="po-page-btn disabled" aria-disabled="true">
                                <span>Next</span>
                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                            </span>
                        @endif
                    </div>
                @endif
            </div>
        @endif
    </div>

</div>

{{-- MODAL DIALOGS LENGKAP --}}
@include('penjualan.so.partials.modal-cancel-so')

@endsection

@push('scripts')
    <script>
        window.appConfig = {
            autoOpenPdf: @json(session('auto_open_pdf'))
        };
    </script>
    <script src="{{ asset('js/penjualan/so/so-index.js') }}"></script>
@endpush

@extends('layouts.app')

@section('title', 'Sortir Ulang & Rework - ERP PT Mirasa')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/penjualan/retur/retur-index.css') }}?v={{ filemtime(public_path('css/penjualan/retur/retur-index.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/produksi/rework-index.css') }}?v={{ filemtime(public_path('css/produksi/rework-index.css')) }}">
@endpush

@section('content')

{{-- TOP HEADER COMMAND --}}
<div style="display: flex; justify-content: space-between; align-items: flex-end; margin-bottom: 1.5rem; flex-wrap: wrap; gap: 1rem;">
    <div>
        <div style="font-size: 0.6875rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.08em; color: #64748b; margin-bottom: 0.25rem;">Produksi</div>
        <h1 style="font-size: 1.625rem; font-weight: 700; color: #0f172a; letter-spacing: -0.025em; line-height: 1.25; margin: 0;">
            Sortir Ulang &amp; Rework
        </h1>
        <p style="font-size: 0.8125rem; color: #64748b; margin: 0.35rem 0 0 0; line-height: 1.45;">
            Monitoring antrean barang retur dan hold QC, pembongkaran menjadi curah siap kemas ulang (Kg), serta pemulihan karton bekas IFM.
        </p>
    </div>

    <div style="display: flex; gap: 0.6rem; flex-wrap: wrap; align-items: center;">
        @if(Auth::user()->canCreateProduksi())
            <a href="{{ route('produksi.rework.create') }}" class="btn-rt-pill-dark">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                <span>Catat Sortir Ulang</span>
            </a>
        @endif
    </div>
</div>

@if(session('success'))
    <div style="background: #ecfdf5; border: 1.5px solid #a7f3d0; border-radius: 10px; padding: 0.85rem 1.25rem; color: #065f46; margin-bottom: 1.25rem; font-size: 0.85rem; font-weight: 600;">
        {{ session('success') }}
    </div>
@endif

@if(session('error'))
    <div style="background: #fef2f2; border: 1.5px solid #fecaca; border-radius: 10px; padding: 0.85rem 1.25rem; color: #991b1b; margin-bottom: 1.25rem; font-size: 0.85rem; font-weight: 600;">
        {{ session('error') }}
    </div>
@endif

{{-- 4 KARTU METRIK RINGKASAN (100% STANDAR PEMAKAIAN BAHAN / HASIL PRODUKSI) --}}
<div class="rwk-metrics-grid">
    <div class="rwk-metric-card">
        <div class="rwk-metric-top">
            <div class="rwk-metric-header-left">
                <span class="rwk-metric-icon">
                    <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                </span>
                <span class="rwk-metric-label">Antrean Retur / Hold</span>
            </div>
            <span class="rwk-metric-dots">&bull;&bull;&bull;</span>
        </div>
        <div class="rwk-metric-value">
            {{ number_format($kpi['queue_count'], 0, ',', '.') }}
            <span class="rwk-metric-unit">Batch ({{ number_format($kpi['queue_qty'], 0, ',', '.') }} unit)</span>
        </div>
        <div class="rwk-metric-footer">Menunggu dibongkar &amp; ditimbang ulang</div>
    </div>

    <div class="rwk-metric-card">
        <div class="rwk-metric-top">
            <div class="rwk-metric-header-left">
                <span class="rwk-metric-icon">
                    <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                </span>
                <span class="rwk-metric-label">Total Dokumen Rework</span>
            </div>
            <span class="rwk-metric-dots">&bull;&bull;&bull;</span>
        </div>
        <div class="rwk-metric-value">{{ number_format($kpi['total_docs'], 0, ',', '.') }}</div>
        <div class="rwk-metric-footer">Berita acara sortir ulang tercatat</div>
    </div>

    <div class="rwk-metric-card">
        <div class="rwk-metric-top">
            <div class="rwk-metric-header-left">
                <span class="rwk-metric-icon">
                    <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                </span>
                <span class="rwk-metric-label">Curah Layak Olah</span>
            </div>
            <span class="rwk-metric-dots">&bull;&bull;&bull;</span>
        </div>
        <div class="rwk-metric-value">
            {{ number_format($kpi['total_curah_kg'], 2, ',', '.') }}
            <span class="rwk-metric-unit">Kg</span>
        </div>
        <div class="rwk-metric-footer">Masuk stok WIP batch RWK siap kemas</div>
    </div>

    <div class="rwk-metric-card">
        <div class="rwk-metric-top">
            <div class="rwk-metric-header-left">
                <span class="rwk-metric-icon">
                    <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86l-7.5 13A1 1 0 003.65 18h16.7a1 1 0 00.86-1.5l-7.5-13a1 1 0 00-1.72 0z"/></svg>
                </span>
                <span class="rwk-metric-label">Total Afkir &amp; Remahan</span>
            </div>
            <span class="rwk-metric-dots">&bull;&bull;&bull;</span>
        </div>
        <div class="rwk-metric-value">
            {{ number_format($kpi['total_afkir_kg'], 2, ',', '.') }}
            <span class="rwk-metric-unit">Kg</span>
        </div>
        <div class="rwk-metric-footer">Afkir lengket, remahan &amp; susut sortir</div>
    </div>
</div>

{{-- MAIN UNIFIED CARD --}}
<div class="rt-main-card">
    <div class="rt-control-bar">
        <div class="rt-top-row">
            {{-- Segmented 2-Tab Switcher (Selaras Faktur & PO Penjualan) --}}
            <div class="rwk-switcher-pills">
                <a href="{{ route('produksi.rework.index', array_merge(request()->except('page'), ['tab' => 'antrean'])) }}"
                   class="rwk-switcher-tab {{ $activeTab === 'antrean' ? 'active' : '' }}">
                    <span>Antrean Siap Sortir</span>
                    <span class="rwk-tab-badge">{{ $returQueue->total() }}</span>
                </a>
                <a href="{{ route('produksi.rework.index', array_merge(request()->except('page'), ['tab' => 'riwayat'])) }}"
                   class="rwk-switcher-tab {{ $activeTab === 'riwayat' ? 'active' : '' }}">
                    <span>Riwayat Hasil Sortir</span>
                    <span class="rwk-tab-badge">{{ $reworkDocs->total() }}</span>
                </a>
            </div>

            <div class="rt-total-badge">
                Total: <strong>{{ $activeTab === 'riwayat' ? number_format($reworkDocs->total(), 0, ',', '.') . ' dokumen' : number_format($returQueue->total(), 0, ',', '.') . ' batch' }}</strong>
            </div>
        </div>

        <form id="rwkFilterForm" action="{{ route('produksi.rework.index') }}" method="GET" class="rt-filter-form">
            <input type="hidden" name="tab" value="{{ $activeTab }}">
            <div class="rt-search-wrapper">
                <span class="rt-search-icon">
                    <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                </span>
                <input type="text" id="rwkSearchInput" name="search" value="{{ $search }}" autocomplete="off"
                       placeholder="Cari No. Dokumen, No. Retur, Customer, Batch, atau Produk..." class="rt-search-input">
            </div>

            <div class="rt-date-range-group">
                <input type="date" name="date_from" value="{{ $dateFrom }}" class="rt-date-input" onchange="this.form.submit()" title="Dari Tanggal">
                <span class="rt-date-sep">s/d</span>
                <input type="date" name="date_to" value="{{ $dateTo }}" class="rt-date-input" onchange="this.form.submit()" title="Sampai Tanggal">
            </div>

            <select name="gudang_id" class="rt-select-control" onchange="this.form.submit()" aria-label="Filter Gudang">
                <option value="">Semua Gudang</option>
                @foreach($gudangList as $g)
                    <option value="{{ $g->gudang_id }}" {{ (string) $gudangId === (string) $g->gudang_id ? 'selected' : '' }}>
                        {{ $g->gudang_nm }}
                    </option>
                @endforeach
            </select>

            <a href="{{ route('produksi.rework.index', ['tab' => $activeTab]) }}" class="btn-rt-reset" style="text-decoration: none;">
                <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                <span>Reset</span>
            </a>
        </form>
    </div>

    <div style="width: 100%; overflow-x: hidden;">
        @if($activeTab === 'antrean')
            <table class="table-retur" style="width: 100%; table-layout: auto;">
                <thead>
                    <tr>
                        <th style="width: 36px; text-align: center;">No.</th>
                        <th>Dokumen Retur &amp; Customer</th>
                        <th>Rincian Barang &amp; Batch</th>
                        <th>Lokasi Gudang</th>
                        <th style="text-align: right; white-space: nowrap;">Sisa Stok</th>
                        <th style="text-align: right; white-space: nowrap;">HPP Satuan</th>
                        <th style="text-align: center; white-space: nowrap;">Status</th>
                        <th style="width: 78px; text-align: center;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($returQueue as $idx => $batch)
                        @php
                            $satuanNm = $batch->barang?->satuanDasar?->satuan_nm ?? ($batch->barang?->jenisBarang?->jenis_barang_cd === 'FG' ? 'Karton' : 'Kg');
                            $gradeLbl = strtoupper(trim((string) ($batch->grade_cd ?: 'NON-GRADE')));
                            $statusLbl = strtoupper(trim((string) ($batch->status_batch ?: 'RELEASED')));
                            $ref = $batch->retur_ref ?? null;
                            $isHold = ($gradeLbl === 'RETUR' || $statusLbl !== 'RELEASED');
                            $menuId = 'dropdown-rwk-queue-' . $batch->stok_id;
                            $alasanTitle = !empty($ref['alasan_txt']) ? $ref['alasan_txt'] : '';
                        @endphp
                        <tr>
                            <td style="text-align: center; color: #64748b; font-weight: 600;">{{ ($returQueue->firstItem() ?? 1) + $idx }}</td>
                            <td title="{{ $alasanTitle }}">
                                @if($ref)
                                    <div style="display: flex; align-items: center; gap: 0.4rem; flex-wrap: wrap;">
                                        <span style="font-weight: 700; color: #0f172a; font-size: 0.8125rem;">{{ $ref['retur_no'] }}</span>
                                        <span style="font-size: 0.72rem; color: #64748b;">&bull; {{ $ref['retur_tgl'] }}</span>
                                    </div>
                                    <div style="font-size: 0.76rem; color: #475569; margin-top: 2px; max-width: 290px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                        {{ $ref['customer_nm'] }}@if($alasanTitle) &mdash; <span style="color: #64748b;">{{ $alasanTitle }}</span>@endif
                                    </div>
                                @else
                                    <div style="font-weight: 700; color: #0f172a; font-size: 0.8125rem;">Stok Hold / QC Gudang</div>
                                    <div style="font-size: 0.74rem; color: #64748b; margin-top: 2px;">Non-Retur Penjualan</div>
                                @endif
                            </td>
                            <td>
                                <div style="font-weight: 700; color: #0f172a;">{{ $batch->barang?->barang_nm ?? '-' }}</div>
                                <div style="margin-top: 3px; display: flex; gap: 6px; align-items: center; flex-wrap: wrap;">
                                    <span class="rwk-mono-chip">{{ $batch->batch_no }}</span>
                                    <span style="font-size: 0.71rem; color: #64748b;">
                                        Exp: {{ $batch->expired_tgl ? $batch->expired_tgl->format('d/m/Y') : '-' }}
                                    </span>
                                </div>
                            </td>
                            <td style="color: #475569; font-weight: 500; white-space: nowrap;">{{ $batch->gudang?->gudang_nm ?? '-' }}</td>
                            <td style="text-align: right; font-weight: 700; color: #0f172a; white-space: nowrap;" class="col-tabular">
                                {{ number_format((float) $batch->sisa_qty, 2, ',', '.') }} {{ $satuanNm }}
                            </td>
                            <td style="text-align: right; color: #0f172a; font-weight: 600; white-space: nowrap;" class="col-tabular">
                                Rp {{ number_format((float) $batch->harga_satuan, 0, ',', '.') }}
                            </td>
                            <td style="text-align: center; white-space: nowrap;">
                                @if($isHold)
                                    <span class="rwk-status-pill rwk-status-hold">{{ $gradeLbl === 'RETUR' ? 'Retur' : $gradeLbl }} &bull; {{ $statusLbl }}</span>
                                @else
                                    <span class="rwk-status-pill rwk-status-ok">{{ $gradeLbl === 'RETUR' ? 'Retur' : $gradeLbl }} &bull; {{ $statusLbl }}</span>
                                @endif
                            </td>
                            <td style="text-align: center; white-space: nowrap;">
                                <button type="button" class="btn-action-trigger" onclick="toggleSmartActionDropdown(this, event, '{{ $menuId }}')">
                                    <span>Aksi</span>
                                    <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                </button>
                                <div id="{{ $menuId }}" class="action-dropdown-menu">
                                    @if(Auth::user()->canCreateProduksi())
                                        <a href="{{ route('produksi.rework.create', ['gudang_id' => $batch->gudang_id, 'barang_id' => $batch->barang_id, 'batch_no' => $batch->batch_no, 'grade_cd' => $batch->grade_cd]) }}"
                                           class="action-dropdown-item" style="font-weight: 600; color: #0f172a;">
                                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                                            <span>Bongkar &amp; Sortir</span>
                                        </a>
                                    @endif
                                    <a href="{{ route('produksi.stok.ledger', ['barang_id' => $batch->barang_id, 'gudang_id' => $batch->gudang_id]) }}"
                                       class="action-dropdown-item">
                                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                                        <span>Lacak di Kartu Stok</span>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" style="text-align: center; padding: 3rem 1.25rem; color: #64748b;">
                                <div style="font-weight: 700; color: #0f172a; margin-bottom: 0.35rem;">Tidak ada antrean retur / hold yang menunggu dibongkar</div>
                                <div style="font-size: 0.8rem;">
                                    Untuk menyortir batch FG atau WIP secara manual, klik <strong>+ Catat Sortir Ulang</strong> di kanan atas.
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

            @include('penjualan.partials.pagination-modern', [
                'paginator' => $returQueue,
                'unit' => 'batch',
                'perPage' => $perPage,
            ])
        @else
            <table class="table-retur" style="width: 100%; table-layout: auto;">
                <thead>
                    <tr>
                        <th style="width: 36px; text-align: center;">No.</th>
                        <th>Dokumen &amp; Tanggal</th>
                        <th>Gudang &amp; Catatan Asal</th>
                        <th>Curah Tujuan &amp; Batch RWK</th>
                        <th style="text-align: right; white-space: nowrap;">Curah (Kg)</th>
                        <th style="text-align: right; white-space: nowrap;">Afkir (Kg)</th>
                        <th style="text-align: right; white-space: nowrap;">HPP / Kg</th>
                        <th style="text-align: center; white-space: nowrap;">Status</th>
                        <th style="width: 78px; text-align: center;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($reworkDocs as $idx => $doc)
                        @php
                            $kw2Detail = $doc->details->firstWhere('kategori_output', 'KW2') ?? $doc->details->first();
                            $targetNm = $kw2Detail?->barang?->barang_nm ?? 'Curah Sortir (WIP)';
                            $sisaCurahKg = (float) ($rwkRemainingMap[$doc->batch_wip_no ?? ''] ?? 0);
                            $menuId = 'dropdown-rwk-doc-' . $doc->produksi_id;
                        @endphp
                        <tr>
                            <td style="text-align: center; color: #64748b; font-weight: 600;">
                                {{ $reworkDocs->firstItem() + $idx }}
                            </td>
                            <td>
                                <a href="{{ route('produksi.show', $doc->produksi_id) }}" style="font-weight: 700; color: #0f172a; text-decoration: none;">
                                    {{ $doc->produksi_no }}
                                </a>
                                <div style="font-size: 0.74rem; color: #64748b; margin-top: 2px;">
                                    {{ $doc->produksi_tgl ? \Carbon\Carbon::parse($doc->produksi_tgl)->format('d/m/Y') : '-' }}
                                </div>
                            </td>
                            <td title="{{ $doc->catatan_txt ?? '' }}">
                                <div style="font-weight: 600; color: #0f172a; font-size: 0.8rem;">{{ $doc->gudang?->gudang_nm ?? '-' }}</div>
                                <div style="font-size: 0.73rem; color: #64748b; margin-top: 2px; max-width: 260px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                    {{ $doc->catatan_txt ?? '-' }}
                                </div>
                            </td>
                            <td>
                                <div style="font-weight: 700; color: #0f172a; font-size: 0.8rem;">{{ $targetNm }}</div>
                                <div style="margin-top: 3px; display: flex; gap: 4px; flex-wrap: wrap;">
                                    <span class="rwk-mono-chip">{{ $doc->batch_wip_no ?? '-' }}</span>
                                    <span class="rwk-mono-chip">KW 2</span>
                                </div>
                            </td>
                            <td style="text-align: right; font-weight: 700; color: #0f172a; white-space: nowrap;" class="col-tabular">
                                {{ number_format((float) $doc->total_wip_qty, 2, ',', '.') }}
                            </td>
                            <td style="text-align: right; color: #475569; font-weight: 600; white-space: nowrap;" class="col-tabular">
                                {{ number_format((float) $doc->waste_total_qty, 2, ',', '.') }}
                            </td>
                            <td style="text-align: right; font-weight: 700; color: #0f172a; white-space: nowrap;" class="col-tabular">
                                Rp {{ number_format((float) $doc->hpp_per_kg, 0, ',', '.') }}
                            </td>
                            <td style="text-align: center; white-space: nowrap;">
                                @if($sisaCurahKg > 0.001)
                                    <span class="rwk-status-pill rwk-status-hold">Siap Kemas ({{ number_format($sisaCurahKg, 2, ',', '.') }} Kg)</span>
                                @else
                                    <span class="rwk-status-pill rwk-status-ok">Sudah Terkemas</span>
                                @endif
                            </td>
                            <td style="text-align: center; white-space: nowrap;">
                                <button type="button" class="btn-action-trigger" onclick="toggleSmartActionDropdown(this, event, '{{ $menuId }}')">
                                    <span>Aksi</span>
                                    <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                </button>
                                <div id="{{ $menuId }}" class="action-dropdown-menu">
                                    @if($sisaCurahKg > 0.001 && Auth::user()->canCreateProduksi())
                                        <a href="{{ route('produksi.packaging.create') }}" class="action-dropdown-item" style="font-weight: 600; color: #0f172a;">
                                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                                            <span>Kemas Ulang</span>
                                        </a>
                                    @endif
                                    <a href="{{ route('produksi.show', $doc->produksi_id) }}" class="action-dropdown-item">
                                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                        <span>Lihat Detail</span>
                                    </a>
                                    <a href="{{ route('produksi.stok.ledger', array_filter(['barang_id' => $kw2Detail?->barang_id, 'gudang_id' => $doc->gudang_id])) }}" class="action-dropdown-item">
                                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                                        <span>Lacak di Kartu Stok</span>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" style="text-align: center; padding: 3rem 1.25rem; color: #64748b;">
                                <div style="font-weight: 700; color: #0f172a; margin-bottom: 0.35rem;">Belum ada riwayat dokumen Sortir Ulang</div>
                                <div style="font-size: 0.8rem;">
                                    Buka tab <strong>Antrean Siap Sortir</strong> atau klik <strong>+ Catat Sortir Ulang</strong> untuk memproses batch pertama.
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

            @include('penjualan.partials.pagination-modern', [
                'paginator' => $reworkDocs,
                'unit' => 'dokumen',
                'perPage' => $perPage,
            ])
        @endif
    </div>
</div>

@endsection

@push('scripts')
<script>
let activeRwkDropdownMenu = null;

function toggleSmartActionDropdown(triggerBtn, event, menuId) {
    if (event) {
        event.stopPropagation();
        event.preventDefault();
    }
    const menu = document.getElementById(menuId);
    if (!menu) return;

    if (activeRwkDropdownMenu === menu) {
        closeRwkDropdown();
        return;
    }
    closeRwkDropdown();

    const rect = triggerBtn.getBoundingClientRect();
    const menuWidth = 200;
    let left = rect.right - menuWidth;
    let top = rect.bottom + 4;
    if (left < 10) left = 10;
    if (top + 160 > window.innerHeight) {
        top = rect.top - 130;
    }

    menu.style.position = 'fixed';
    menu.style.top = top + 'px';
    menu.style.left = left + 'px';
    menu.style.display = 'block';
    triggerBtn.classList.add('active');
    activeRwkDropdownMenu = menu;
}

function closeRwkDropdown() {
    if (activeRwkDropdownMenu) {
        activeRwkDropdownMenu.style.display = 'none';
        activeRwkDropdownMenu = null;
    }
    document.querySelectorAll('.btn-action-trigger.active').forEach(b => b.classList.remove('active'));
}

document.addEventListener('click', function (e) {
    if (activeRwkDropdownMenu && !activeRwkDropdownMenu.contains(e.target)) {
        closeRwkDropdown();
    }
});
window.addEventListener('scroll', closeRwkDropdown, true);
window.addEventListener('resize', closeRwkDropdown);

document.addEventListener('DOMContentLoaded', function () {
    const searchInput = document.getElementById('rwkSearchInput');
    const filterForm = document.getElementById('rwkFilterForm');
    if (searchInput && filterForm) {
        let timer = null;
        searchInput.addEventListener('input', function () {
            clearTimeout(timer);
            timer = setTimeout(function () {
                filterForm.submit();
            }, 450);
        });
    }
});
</script>
@endpush

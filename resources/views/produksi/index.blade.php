@extends('layouts.app')

@section('title', 'Modul Produksi & Manufaktur - PT Mirasa Food Industry')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/produksi/produksi-index.css') }}?v={{ filemtime(public_path('css/produksi/produksi-index.css')) }}">
@endpush

@section('content')
<div style="margin-bottom: 1.25rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem;">
    <div>
        <div style="font-size: 0.6875rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.08em; color: #64748b; margin-bottom: 0.25rem;">Produksi</div>
        <h1 style="font-size: 1.625rem; font-weight: 700; color: #0f172a; margin: 0; letter-spacing: -0.025em; line-height: 1.25;">
            Hasil Barang Produksi Pabrik
        </h1>
        <p style="margin: 0.35rem 0 0 0; font-size: 0.8125rem; color: #64748b; line-height: 1.45;">
            Pencatatan output fisik barang setengah jadi (WIP) hasil olahan &amp; penggorengan, histori pengerjaan shift, dan mutasi kartu stok gudang simpan.
        </p>
    </div>

    <div style="display: flex; gap: 0.5rem; align-items: center; flex-wrap: wrap;">
        <a id="btnExportHasilExcel"
           href="{{ route('produksi.export-hasil', request()->all()) }}" 
           class="btn-pill-outline" 
           title="Download data hasil produksi format Excel (.xlsx)">
            <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
            <span>Export Excel</span>
        </a>

        <button type="button" 
                onclick="openModalImportHasil()" 
                class="btn-pill-outline" 
                title="Import data hasil produksi dari berkas Excel">
            <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
            <span>Import Excel</span>
        </button>
    </div>
</div>

{{-- NOTIFIKASI SUKSES & ERROR --}}
@if(session('success'))
    <div style="background: #ecfdf5; border: 1.5px solid #a7f3d0; border-radius: 8px; padding: 0.85rem 1.25rem; color: #065f46; margin-bottom: 1.25rem; font-size: 0.875rem; font-weight: 600;">
        <span>{{ session('success') }}</span>
    </div>
@endif

@if(session('error'))
    <div style="background: #fef2f2; border: 1.5px solid #fecaca; border-radius: 8px; padding: 0.85rem 1.25rem; color: #991b1b; margin-bottom: 1.25rem; font-size: 0.875rem; font-weight: 600;">
        <span>{{ session('error') }}</span>
    </div>
@endif

@php
    $pageTotalBeratKg = $produksiList->getCollection()->sum(function($p) {
        return $p->details->sum('qty_kg');
    });
    $pageTotalSisaStok = $produksiList->getCollection()->sum(function($p) {
        return $p->details->sum(fn($d) => (float) ($d->sisa_stok ?? $d->qty_kg));
    });
    $totalCount = $produksiList->total();
    $statLabel = 'Total Dokumen Produksi';
    $statSubtext = 'SPK / Proses Produksi Pabrik';
    $statUnit = 'Dokumen';
@endphp

    {{-- 3 KARTU METRIK EKSEKUTIF (100% SERAGAM DENGAN PEMAKAIAN BAHAN) --}}
    <div class="prd-metrics-grid" id="produksiMetricGrid">
        {{-- METRIK 1: TOTAL DOKUMEN PRODUKSI --}}
        <div class="prd-metric-card">
            <div class="prd-metric-top">
                <div class="prd-metric-header-left">
                    <span class="prd-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    </span>
                    <span class="prd-metric-label">{{ $statLabel }}</span>
                </div>
                <span class="prd-metric-dots">&bull;&bull;&bull;</span>
            </div>
            <div class="prd-metric-value">
                {{ number_format($totalCount, 0, ',', '.') }}
                <span class="prd-metric-unit">{{ $statUnit }}</span>
            </div>
            <div class="prd-metric-footer">{{ $statSubtext }}</div>
        </div>

        {{-- METRIK 2: TOTAL BERAT HASIL --}}
        <div class="prd-metric-card">
            <div class="prd-metric-top">
                <div class="prd-metric-header-left">
                    <span class="prd-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 6l3 1m0 0l-3 9a5.002 5.002 0 006.001 0M6 7l3 9M6 7l6-2m6 2l3-1m-3 1l-3 9a5.002 5.002 0 006.001 0M18 7l3 9m-3-9l-6-2m0-2v2m0 16V5m0 16H9m3 0h3"/></svg>
                    </span>
                    <span class="prd-metric-label">Total Berat Hasil</span>
                </div>
                <span class="prd-metric-dots">&bull;&bull;&bull;</span>
            </div>
            <div class="prd-metric-value">
                {{ number_format($pageTotalBeratKg, 2, ',', '.') }}
                <span class="prd-metric-unit">kg</span>
            </div>
            <div class="prd-metric-footer">Akumulasi berat bersih output WIP</div>
        </div>

        {{-- METRIK 3: SISA STOK FISIK --}}
        <div class="prd-metric-card">
            <div class="prd-metric-top">
                <div class="prd-metric-header-left">
                    <span class="prd-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                    </span>
                    <span class="prd-metric-label">Sisa Stok Fisik</span>
                </div>
                <span class="prd-metric-dots">&bull;&bull;&bull;</span>
            </div>
            <div class="prd-metric-value">
                {{ number_format($pageTotalSisaStok, 2, ',', '.') }}
                <span class="prd-metric-unit">kg</span>
            </div>
            <div class="prd-metric-footer">Stok fisik WIP belum dikemas</div>
        </div>
    </div>

    {{-- CONTROL BAR & FILTER (SERAGAM DENGAN PO) --}}
    @php
        $todayStr = now()->format('Y-m-d');
        $sevenDaysAgoStr = now()->subDays(6)->format('Y-m-d');
        $monthStartStr = now()->startOfMonth()->format('Y-m-d');
        $monthEndStr = now()->endOfMonth()->format('Y-m-d');
        $curDari = request('tgl_dari');
        $curSampai = request('tgl_sampai');
        $curPeriode = 'custom';
        if (empty($curDari) && empty($curSampai)) {
            $curPeriode = 'all';
        } elseif ($curDari === $todayStr && $curSampai === $todayStr) {
            $curPeriode = 'today';
        } elseif ($curDari === $sevenDaysAgoStr && $curSampai === $todayStr) {
            $curPeriode = '7d';
        } elseif ($curDari === $monthStartStr && $curSampai === $monthEndStr) {
            $curPeriode = 'month';
        }
        $curStatus = strtoupper((string) request('status', ''));
        $baseStatusQuery = request()->except('status', 'page');
        $sc = $statusCounts ?? ['ALL' => $totalCount, 'BELUM_VERIF' => 0, 'POSTED' => 0];
        $hasAnyFilter = !empty(request('search')) || !empty($curDari) || !empty($curSampai) || !empty($curStatus);
    @endphp
    <div class="card" style="margin-bottom: 1.25rem; overflow: hidden;">
        <div class="po-control-bar">
            {{-- Tabs Status Verifikasi Row --}}
            <div class="po-tabs-row">
                <div class="po-status-pills" id="produksiStatusPills">
                    @foreach([
                        ['key' => '',            'label' => 'Semua',            'count' => $sc['ALL'] ?? 0,         'badgeClass' => ''],
                        ['key' => 'BELUM_VERIF', 'label' => 'Belum Verifikasi', 'count' => $sc['BELUM_VERIF'] ?? 0, 'badgeClass' => (($sc['BELUM_VERIF'] ?? 0) > 0 ? 'badge-amber-alert' : 'badge-amber')],
                        ['key' => 'POSTED',      'label' => 'Terverifikasi',    'count' => $sc['POSTED'] ?? 0,      'badgeClass' => ''],
                    ] as $stPill)
                        @php
                            $isStActive = $curStatus === $stPill['key'];
                            $pillParams = $stPill['key'] === '' ? $baseStatusQuery : array_merge($baseStatusQuery, ['status' => $stPill['key']]);
                        @endphp
                        <a href="{{ route('produksi.index', $pillParams) }}"
                           class="po-status-tab {{ $isStActive ? 'active' : '' }}">
                            <span>{{ $stPill['label'] }}</span>
                            <span class="badge-count {{ $stPill['badgeClass'] }}">{{ number_format((int) $stPill['count'], 0, ',', '.') }}</span>
                        </a>
                    @endforeach
                </div>
            </div>

            {{-- Filter Form Row --}}
            <form method="GET" action="{{ route('produksi.index') }}" id="produksiFilterForm" class="po-filter-form">
                <input type="hidden" name="status" value="{{ request('status') }}">

                <div class="po-search-wrapper">
                    <span class="po-search-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                    </span>
                    <input type="text"
                           name="search"
                           id="produksiSearchInput"
                           value="{{ request('search') }}"
                           placeholder="Cari No. Produksi, Kode/Nama Barang, Batch, Gudang, atau Lini..."
                           autocomplete="off"
                           class="po-search-input">
                </div>

                @if(count($entitasOptions ?? []) === 1)
                    @php $singleEnt = $entitasOptions[0]; @endphp
                    <input type="hidden" name="pabrik" id="filterPabrikSelect" value="{{ $singleEnt['code'] }}">
                    <span title="Cakupan entitas akun Anda" style="display: inline-flex; align-items: center; gap: 0.4rem; height: 38px; padding: 0 0.8rem; border-radius: 8px; background: #f8fafc; border: 1px solid #cbd5e1; color: #0f172a; font-size: 0.8rem; font-weight: 600; white-space: nowrap; flex-shrink: 0;">
                        <svg width="13" height="13" fill="none" stroke="#475569" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                        </svg>
                        <span>{{ $singleEnt['label'] }}</span>
                    </span>
                @else
                    <select name="pabrik" id="filterPabrikSelect" class="po-select-control" title="Lokasi / Entitas Pabrik">
                        <option value="ALL" {{ ($pabrikFilter ?? 'ALL') === 'ALL' ? 'selected' : '' }}>Semua Lokasi Pabrik</option>
                        @foreach(($entitasOptions ?? []) as $ent)
                            <option value="{{ $ent['code'] }}" {{ ($pabrikFilter ?? 'ALL') === $ent['code'] ? 'selected' : '' }}>
                                {{ $ent['label'] }}
                            </option>
                        @endforeach
                    </select>
                @endif

                @if(count($liniOptions ?? []) === 1)
                    @php $singleLini = $liniOptions[0]; @endphp
                    <input type="hidden" name="lini" id="filterLiniSelect" value="{{ $singleLini['code'] }}">
                    <span title="Cakupan lini produksi akun Anda" style="display: inline-flex; align-items: center; gap: 0.4rem; height: 38px; padding: 0 0.8rem; border-radius: 8px; background: #f8fafc; border: 1px solid #cbd5e1; color: #0f172a; font-size: 0.8rem; font-weight: 600; white-space: nowrap; flex-shrink: 0;">
                        <svg width="13" height="13" fill="none" stroke="#475569" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"/>
                        </svg>
                        <span>{{ $singleLini['name'] }}</span>
                    </span>
                @else
                    <select name="lini" id="filterLiniSelect" class="po-select-control" title="Lini Produksi (Master Lini)">
                        <option value="ALL" {{ ($liniFilter ?? 'ALL') === 'ALL' ? 'selected' : '' }}>Semua Lini</option>
                        @foreach(($liniOptions ?? []) as $liniOpt)
                            <option value="{{ $liniOpt['code'] }}" {{ ($liniFilter ?? 'ALL') === $liniOpt['code'] ? 'selected' : '' }}>
                                {{ $liniOpt['name'] }}
                            </option>
                        @endforeach
                    </select>
                @endif

                <select class="po-select-control" onchange="applyQuickPeriode(this.value)" title="Periode Cepat">
                    <option value="all" {{ $curPeriode === 'all' ? 'selected' : '' }}>Semua Periode</option>
                    <option value="today" {{ $curPeriode === 'today' ? 'selected' : '' }}>Hari Ini</option>
                    <option value="7d" {{ $curPeriode === '7d' ? 'selected' : '' }}>7 Hari Terakhir</option>
                    <option value="month" {{ $curPeriode === 'month' ? 'selected' : '' }}>Bulan Ini</option>
                    @if($curPeriode === 'custom')
                        <option value="custom" selected>Rentang Kustom</option>
                    @endif
                </select>

                <div class="po-date-range-group" title="Rentang Tanggal Produksi">
                    <input type="date" name="tgl_dari" id="filterTglDari" class="po-date-input" value="{{ request('tgl_dari') }}" title="Tanggal Dari" aria-label="Tanggal Dari">
                    <span class="po-date-sep">s/d</span>
                    <input type="date" name="tgl_sampai" id="filterTglSampai" class="po-date-input" value="{{ request('tgl_sampai') }}" title="Tanggal Sampai" aria-label="Tanggal Sampai">
                </div>

                <x-btn-reset :href="route('produksi.index')" auto-hide />
            </form>
        </div>
    </div>

    <script>
        function applyQuickPeriode(val) {
            const dari = document.getElementById('filterTglDari');
            const sampai = document.getElementById('filterTglSampai');
            const form = document.getElementById('produksiFilterForm');
            if (!dari || !sampai || !form) return;
            if (val === 'all') {
                dari.value = '';
                sampai.value = '';
            } else if (val === 'today') {
                dari.value = '{{ $todayStr }}';
                sampai.value = '{{ $todayStr }}';
            } else if (val === '7d') {
                dari.value = '{{ $sevenDaysAgoStr }}';
                sampai.value = '{{ $todayStr }}';
            } else if (val === 'month') {
                dari.value = '{{ $monthStartStr }}';
                sampai.value = '{{ $monthEndStr }}';
            }
            if (val !== 'custom') {
                if (typeof window.runProduksiLiveSearch === 'function') {
                    window.runProduksiLiveSearch();
                } else {
                    form.submit();
                }
            }
        }

        (function () {
            const searchInput = document.getElementById('produksiSearchInput');
            const filterForm = document.getElementById('produksiFilterForm');
            const pabrikSelect = document.getElementById('filterPabrikSelect');
            const liniSelect = document.getElementById('filterLiniSelect');
            const tglDari = document.getElementById('filterTglDari');
            const tglSampai = document.getElementById('filterTglSampai');
            const exportBtn = document.getElementById('btnExportHasilExcel');
            const baseExportUrl = @json(route('produksi.export-hasil'));
            if (!searchInput || !filterForm) return;

            let debounceTimer = null;
            let activeAbort = null;

            async function runLiveSearch() {
                const tableCard = document.getElementById('produksiTableCard');
                const metricGrid = document.getElementById('produksiMetricGrid');
                const statusPills = document.getElementById('produksiStatusPills');
                if (!tableCard) return;

                if (activeAbort) activeAbort.abort();
                activeAbort = new AbortController();

                const params = new URLSearchParams(new FormData(filterForm));
                for (const [k, v] of [...params.entries()]) {
                    if (v === '') params.delete(k);
                }
                const qs = params.toString();
                const targetUrl = filterForm.getAttribute('action') + (qs ? ('?' + qs) : '');
                if (exportBtn) {
                    exportBtn.href = qs ? (baseExportUrl + '?' + qs) : baseExportUrl;
                }

                tableCard.style.opacity = '0.55';
                tableCard.style.transition = 'opacity 0.15s ease';

                try {
                    const resp = await fetch(targetUrl, {
                        headers: { 'X-Requested-With': 'XMLHttpRequest' },
                        signal: activeAbort.signal
                    });
                    if (!resp.ok) throw new Error('HTTP ' + resp.status);
                    const html = await resp.text();
                    const doc = new DOMParser().parseFromString(html, 'text/html');
                    const nextTable = doc.getElementById('produksiTableCard');
                    const nextMetrics = doc.getElementById('produksiMetricGrid');
                    const nextPills = doc.getElementById('produksiStatusPills');

                    if (nextTable) tableCard.innerHTML = nextTable.innerHTML;
                    if (metricGrid && nextMetrics) metricGrid.innerHTML = nextMetrics.innerHTML;
                    if (statusPills && nextPills) statusPills.innerHTML = nextPills.innerHTML;
                    window.history.replaceState({}, '', targetUrl);
                } catch (err) {
                    if (err.name !== 'AbortError') console.error('Live search error:', err);
                } finally {
                    tableCard.style.opacity = '1';
                }
            }

            window.runProduksiLiveSearch = runLiveSearch;

            searchInput.addEventListener('input', function () {
                clearTimeout(debounceTimer);
                debounceTimer = setTimeout(runLiveSearch, 250);
            });
            if (pabrikSelect) pabrikSelect.addEventListener('change', runLiveSearch);
            if (liniSelect) liniSelect.addEventListener('change', runLiveSearch);
            if (tglDari) tglDari.addEventListener('change', runLiveSearch);
            if (tglSampai) tglSampai.addEventListener('change', runLiveSearch);
            filterForm.addEventListener('submit', function (e) {
                e.preventDefault();
                runLiveSearch();
            });
        })();

        function toggleProduksiDetailRow(btn, detailId, mainId) {
            const detailRow = document.getElementById(detailId);
            const mainRow = document.getElementById(mainId);
            if (!detailRow) return;
            const willOpen = !detailRow.classList.contains('is-open');
            detailRow.classList.toggle('is-open', willOpen);
            if (mainRow) mainRow.classList.toggle('is-expanded', willOpen);
            if (btn) {
                btn.classList.toggle('is-open', willOpen);
                btn.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
            }
        }
        window.toggleProduksiDetailRow = toggleProduksiDetailRow;
    </script>

    {{-- WADAH TABEL UTAMA (SERAGAM DENGAN MODUL LAIN: CARD ENTERPRISE) --}}
    <div class="card" id="produksiTableCard" style="margin-bottom: 1.5rem; overflow: hidden;">
        {{-- HEADER TABEL DAFTAR DOKUMEN HASIL PRODUKSI --}}
        <div style="background: #ffffff; padding: 0.85rem 1.25rem; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem;">
            <div style="display: flex; align-items: center; gap: 0.6rem;">
                <h3 style="margin: 0; font-size: 0.95rem; font-weight: 700; color: #0f172a;">Daftar Dokumen Hasil Produksi</h3>
                <span style="font-size: 0.75rem; color: #64748b; background: #f1f5f9; padding: 0.15rem 0.5rem; border-radius: 4px; font-weight: 600;">
                    {{ number_format($totalCount, 0, ',', '.') }} Dokumen
                </span>
            </div>

            <div style="display: flex; align-items: center; gap: 0.85rem; flex-wrap: wrap;">
                <span style="background: #f8fafc; color: #0f172a; border: 1px solid #cbd5e1; font-size: 0.825rem; font-weight: 700; padding: 0.3rem 0.75rem; border-radius: 6px; display: inline-flex; align-items: center; gap: 0.4rem;">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 6l3 1m0 0l-3 9a5.002 5.002 0 006.001 0M6 7l3 9M6 7l6-2m6 2l3-1m-3 1l-3 9a5.002 5.002 0 006.001 0M18 7l3 9m-3-9l-6-2m0-2v2m0 16V5m0 16H9m3 0h3"/></svg>
                    <span>Total Berat:</span>
                    <strong style="font-size: 0.9rem; font-family: monospace;">{{ number_format($pageTotalBeratKg, 2, ',', '.') }} kg</strong>
                </span>
            </div>
        </div>
            {{-- VIEW 1: DAFTAR DOKUMEN PRODUKSI (SERAGAM MODEL EXPANDABLE PENERIMAAN BARANG / GRN) --}}
            <div style="overflow-x: auto;">
                <table class="table-prod-main">
                    <thead>
                        <tr>
                            <th style="padding: 0.75rem 0.75rem; width: 46px; text-align: center; font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.04em;">No</th>
                            <th style="padding: 0.75rem 0.85rem; min-width: 215px; font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.04em;">Nomor Produksi</th>
                            <th style="padding: 0.75rem 0.85rem; min-width: 145px; font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.04em;">Tanggal &amp; Shift</th>
                            <th style="padding: 0.75rem 0.85rem; min-width: 175px; font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.04em;">Gudang Simpan</th>
                            <th style="padding: 0.75rem 0.85rem; min-width: 240px; font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.04em;">Produk &amp; Varian (WIP)</th>
                            <th style="padding: 0.75rem 0.85rem; width: 155px; text-align: right; font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.04em;">Total Output Netto</th>
                            <th style="padding: 0.75rem 0.85rem; width: 165px; text-align: center; font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.04em;">Status</th>
                            <th style="padding: 0.75rem 0.85rem; width: 92px; text-align: right; font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.04em;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($produksiList as $idx => $prod)
                            @php
                                $menuId = 'menu-prod-' . $prod->produksi_id;
                                $mainRowId = 'prod-main-' . $prod->produksi_id;
                                $detailRowId = 'prod-detail-' . $prod->produksi_id;
                                $zebraClass = ($idx % 2 === 1) ? 'is-zebra-even' : 'is-zebra-odd';
                                $isPendingBatch = in_array(strtoupper(trim($prod->batch_wip_no ?? '')), ['BELUM TERBIT', 'PENDING', '-']) || empty($prod->batch_wip_no);
                                $isReworkDoc = str_contains(strtoupper($prod->lini_produksi ?? ''), 'SORTIR') || str_contains(strtoupper($prod->lini_produksi ?? ''), 'REWORK');
                                $liniClean = trim(str_ireplace('PRODUKSI', '', $prod->lini_produksi ?? ''));
                                $totalDocKg = (float) $prod->details->sum('qty_kg');
                                $detailCount = $prod->details->count();
                                $primaryItem = $prod->details->sortByDesc('qty_kg')->first();
                                $otherCount = max(0, $detailCount - 1);

                                $rowEntityCd = \App\Models\MasterData\MstGudang::resolveRecordFilterCode($prod->lokasi_pabrik, $prod->gudang);
                                $rowEntityNm = collect($entitasOptions ?? [])->firstWhere('code', $rowEntityCd)['name'] ?? ($prod->gudang?->gudang_nm ?? $rowEntityCd);

                                $rawCreatorIdx = $prod->created_by;
                                $creatorNameIdx = (is_numeric($rawCreatorIdx) && isset($creatorMap[(int) $rawCreatorIdx]))
                                    ? $creatorMap[(int) $rawCreatorIdx]
                                    : ($rawCreatorIdx ?: 'Operator');

                                $verifiedDetailsDoc = $prod->details->where('verif_status', 'VERIFIED');
                                $docSelisih = (float) $verifiedDetailsDoc->sum('selisih_qty');
                                $docMasukGdgKg = (float) $verifiedDetailsDoc->sum(function ($d) {
                                    $qSetor = $d->qty_hasil > 0 ? (float) $d->qty_hasil : (float) $d->qty_kg;
                                    $qTerima = $d->qty_terima_gudang !== null ? (float) $d->qty_terima_gudang : $qSetor;
                                    $ratio = ($qSetor > 0 && (float) $d->qty_kg > 0) ? ((float) $d->qty_kg / $qSetor) : 1;
                                    return round($qTerima * $ratio, 2);
                                });
                            @endphp
                            <tr id="{{ $mainRowId }}" class="prod-main-row {{ $zebraClass }}">
                                {{-- 1. NO --}}
                                <td style="padding: 0.85rem 0.75rem; text-align: center; color: #64748b; font-size: 0.84rem; vertical-align: middle;">
                                    {{ $produksiList->firstItem() + $idx }}
                                </td>

                                {{-- 2. NOMOR PRODUKSI + TOMBOL EXPAND CHEVRON (IDENTIK GRN) --}}
                                <td style="padding: 0.85rem 0.85rem; vertical-align: middle;">
                                    <div class="prod-no-wrap">
                                        <button type="button"
                                                class="prod-expand-btn"
                                                onclick="toggleProduksiDetailRow(this, '{{ $detailRowId }}', '{{ $mainRowId }}')"
                                                title="Rincian varian output &amp; verifikasi gudang"
                                                aria-expanded="false"
                                                aria-controls="{{ $detailRowId }}">
                                            <svg class="chevron-icon" width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 5l7 7-7 7"/>
                                            </svg>
                                        </button>
                                        <div style="min-width: 0; flex: 1;">
                                            <div style="display: flex; align-items: center; gap: 0.35rem; flex-wrap: wrap;">
                                                <a href="{{ route('produksi.show', $prod->produksi_id) }}" 
                                                   class="prod-doc-title"
                                                   style="font-size: 0.86rem;"
                                                   title="Klik untuk melihat detail SPK dokumen produksi ini">
                                                    {{ $prod->produksi_no }}
                                                </a>
                                                @if($isReworkDoc)
                                                    <span class="badge-rework-tag">REWORK</span>
                                                @endif
                                            </div>
                                            <div style="font-size: 0.73rem; color: #64748b; margin-top: 2px;">
                                                @if($isPendingBatch)
                                                    Batch: Belum Terbit
                                                @else
                                                    Batch: <span style="font-family: monospace; color: #475569; font-weight: 600;">{{ $prod->batch_wip_no }}</span>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                </td>

                                {{-- 3. TANGGAL & SHIFT --}}
                                <td style="padding: 0.85rem 0.85rem; vertical-align: middle;">
                                    <div style="font-size: 0.84rem; color: #0f172a; font-weight: 600;">
                                        {{ \Carbon\Carbon::parse($prod->produksi_tgl)->format('d/m/Y') }}
                                    </div>
                                    <div style="font-size: 0.73rem; color: #64748b; margin-top: 2px;">
                                        @if($prod->shift_cd)
                                            Shift {{ $prod->shift_cd }}
                                        @endif
                                        @if($liniClean)
                                            &bull; {{ $liniClean }}
                                        @endif
                                    </div>
                                </td>

                                {{-- 4. GUDANG SIMPAN + BADGE ENTITAS (IDENTIK GRN) --}}
                                <td style="padding: 0.85rem 0.85rem; vertical-align: middle;">
                                    <div style="font-size: 0.82rem; color: #0f172a; font-weight: 500; line-height: 1.35;">
                                        {{ $prod->gudang?->gudang_nm ?? '-' }}
                                    </div>
                                    <div style="margin-top: 4px;">
                                        @if($rowEntityCd === 'BMB')
                                            <span style="display: inline-block; font-size: 0.68rem; background: #ede9fe; color: #6d28d9; border: 1px solid #c4b5fd; padding: 0.08rem 0.4rem; border-radius: 4px; font-weight: 700;" title="{{ $rowEntityNm }}">BMB</span>
                                        @elseif($rowEntityCd === 'MFI')
                                            <span style="display: inline-block; font-size: 0.68rem; background: #f1f5f9; color: #334155; border: 1px solid #cbd5e1; padding: 0.08rem 0.4rem; border-radius: 4px; font-weight: 700;" title="{{ $rowEntityNm }}">MFI</span>
                                        @else
                                            <span style="display: inline-block; font-size: 0.68rem; background: #f1f5f9; color: #334155; border: 1px solid #cbd5e1; padding: 0.08rem 0.4rem; border-radius: 4px; font-weight: 700;" title="{{ $rowEntityNm }}">{{ $rowEntityCd }}</span>
                                        @endif
                                    </div>
                                </td>

                                {{-- 5. PRODUK & VARIAN (WIP) --}}
                                <td style="padding: 0.85rem 0.85rem; vertical-align: middle;">
                                    @if($primaryItem)
                                        <div style="display: flex; align-items: center; gap: 0.4rem; flex-wrap: wrap;">
                                            <span style="font-weight: 700; color: #0f172a; font-size: 0.84rem;">
                                                {{ $primaryItem->barang?->barang_nm ?? '-' }}
                                            </span>
                                            @if($primaryItem->barang?->barang_cd)
                                                <span style="font-size: 0.7rem; background: #f1f5f9; color: #475569; border: 1px solid #e2e8f0; padding: 0.08rem 0.42rem; border-radius: 4px; font-weight: 600; font-family: monospace;">
                                                    {{ $primaryItem->barang->barang_cd }}
                                                </span>
                                            @endif
                                            @if($otherCount > 0)
                                                <span style="font-size: 0.76rem; color: #64748b; font-weight: 500;">
                                                    (+{{ $otherCount }} varian lain)
                                                </span>
                                            @endif
                                        </div>
                                    @else
                                        <span style="color: #94a3b8; font-size: 0.8rem;">-</span>
                                    @endif
                                </td>

                                {{-- 6. TOTAL OUTPUT NETTO --}}
                                <td style="padding: 0.85rem 0.85rem; text-align: right; vertical-align: middle;">
                                    <div style="font-weight: 800; color: #0f172a; font-size: 0.92rem; font-variant-numeric: tabular-nums; line-height: 1.2;">
                                        {{ number_format($totalDocKg, 2, ',', '.') }}
                                    </div>
                                    <div style="font-size: 0.72rem; color: #64748b; margin-top: 2px;">
                                        @if(abs($docSelisih) > 0.0001)
                                            <span style="color: {{ $docSelisih < 0 ? '#b91c1c' : '#0369a1' }}; font-weight: 700;" title="Masuk gudang: {{ number_format($docMasukGdgKg, 2, ',', '.') }} kg">
                                                Kg &bull; Selisih {{ $docSelisih > 0 ? '+' : '' }}{{ number_format($docSelisih, 1, ',', '.') }}
                                            </span>
                                        @else
                                            Kg Output Bersih
                                        @endif
                                    </div>
                                </td>

                                {{-- 7. STATUS --}}
                                <td style="padding: 0.85rem 0.85rem; text-align: center; vertical-align: middle;">
                                    @php
                                        $prodStatusUp = strtoupper((string) ($prod->status_cd ?? ''));
                                        $prodIsHppFinal = (bool) ($prod->is_hpp_final ?? false);
                                    @endphp
                                    @if(in_array($prodStatusUp, ['VOID', 'CANCELLED'], true))
                                        <span style="display: inline-flex; align-items: center; gap: 5px; font-size: 0.72rem; background: #fef2f2; color: #dc2626; border: 1px solid #fecaca; padding: 0.18rem 0.6rem; border-radius: 9999px; font-weight: 700; white-space: nowrap;">
                                            <span style="width: 6px; height: 6px; border-radius: 50%; background: #dc2626;"></span>
                                            <span>Dibatalkan</span>
                                        </span>
                                    @else
                                        @php
                                            $kgFmt = rtrim(rtrim(number_format($totalDocKg, 2, ',', '.'), '0'), ',') ?: '0';
                                            $stepSetorState = $prodStatusUp === 'DRAFT' ? 'active' : 'done';
                                            $stepVerifState = match ($prodStatusUp) {
                                                'POSTED' => 'done',
                                                'PARTIAL_VERIF' => 'active',
                                                default => 'pending',
                                            };
                                            $stepHppState = $prodIsHppFinal ? 'done' : 'pending';

                                            $prodSteps = [
                                                [
                                                    'label' => 'Setor Output',
                                                    'short_label' => 'Setor',
                                                    'icon' => 'box',
                                                    'state' => $stepSetorState,
                                                    'tooltip' => $stepSetorState === 'done' ? 'Setor: Output produksi sudah diinput' : 'Setor: Masih draft',
                                                ],
                                                [
                                                    'label' => 'Verifikasi Gudang',
                                                    'short_label' => 'Verif',
                                                    'icon' => 'clipboard',
                                                    'state' => $stepVerifState,
                                                    'tooltip' => match ($stepVerifState) {
                                                        'done' => 'Verif: Sudah diverifikasi gudang penuh',
                                                        'active' => 'Verif: Verifikasi gudang sebagian',
                                                        default => 'Verif: Menunggu verifikasi gudang',
                                                    },
                                                ],
                                                [
                                                    'label' => 'HPP Final',
                                                    'short_label' => 'HPP',
                                                    'icon' => 'check',
                                                    'state' => $stepHppState,
                                                    'tooltip' => $stepHppState === 'done' ? 'HPP: Kalkulasi HPP sudah final' : 'HPP: Belum difinalisasi',
                                                ],
                                            ];

                                            $prodSubtext = match (true) {
                                                $prodStatusUp === 'DRAFT' => 'Draft • ' . $kgFmt . ' Kg',
                                                $prodStatusUp === 'PARTIAL_VERIF' => 'Verif Sebagian • ' . $kgFmt . ' Kg',
                                                $prodStatusUp === 'POSTED' && $prodIsHppFinal => 'Terverifikasi • HPP Final',
                                                $prodStatusUp === 'POSTED' => 'Terverifikasi • ' . $kgFmt . ' Kg',
                                                default => 'Menunggu Gudang • ' . $kgFmt . ' Kg',
                                            };
                                        @endphp
                                        <x-row-stepper :steps="$prodSteps" :subtext="$prodSubtext" align="center" />
                                    @endif
                                </td>

                                {{-- 7. AKSI --}}
                                <td style="padding: 0.85rem 0.85rem; text-align: right; position: relative; vertical-align: middle;">
                                    <button type="button" 
                                            class="btn-action-trigger" 
                                            onclick="toggleSmartActionDropdown(this, event, '{{ $menuId }}')">
                                        <span>Aksi</span>
                                        <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                    </button>

                                    <div id="{{ $menuId }}" class="action-dropdown-menu">
                                        <a href="{{ route('produksi.show', $prod->produksi_id) }}" class="action-dropdown-item">
                                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                            <span>Lihat Detail Produksi</span>
                                        </a>

                                        @if(Auth::user()?->canCreateProduksi() && !$prod->is_hpp_final)
                                            <a href="{{ route('produksi.edit', $prod->produksi_id) }}" class="action-dropdown-item">
                                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                                <span>Edit / Tambah Item</span>
                                            </a>
                                        @endif

                                        <a href="{{ route('produksi.show', [$prod->produksi_id, 'preview_doc' => 1]) }}"
                                           data-pdf-preview
                                           data-pdf-title="Bukti Hasil Produksi"
                                           data-pdf-docno="{{ $prod->produksi_no }}"
                                           target="_blank"
                                           rel="noopener"
                                           class="action-dropdown-item">
                                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                                            <span>Cetak Dokumen</span>
                                        </a>

                                        <div class="action-dropdown-divider"></div>
                                        <button type="button" class="action-dropdown-item danger-item" onclick="openDeleteProduksiModal({{ $prod->produksi_id }}, '{{ $prod->produksi_no }}', '{{ \Carbon\Carbon::parse($prod->produksi_tgl)->format('d/m/Y') }}', '{{ $prod->shift_cd }}', '{{ $prod->batch_wip_no }}')">
                                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                            <span>Hapus Produksi</span>
                                        </button>
                                    </div>
                                </td>
                            </tr>

                            {{-- BARIS RINCIAN (IDENTIK CARD SUB-ROW PENERIMAAN BARANG / GRN) --}}
                            <tr id="{{ $detailRowId }}" class="prod-detail-row {{ $zebraClass }}">
                                <td colspan="8">
                                    <div class="prod-detail-box">
                                        <div class="prod-detail-meta-strip">
                                            <div style="display: flex; align-items: center; gap: 0.75rem; flex-wrap: wrap;">
                                                <span class="prod-sub-title">Rincian Output &amp; Verifikasi Gudang ({{ $detailCount }} Item)</span>
                                                <span style="font-size: 0.74rem; color: #64748b;">
                                                    Input: <strong style="color: #334155; font-weight: 600;">{{ $creatorNameIdx }}</strong>
                                                    @if($prod->exp_date)
                                                        &bull; Exp: <strong style="color: #334155; font-weight: 600;">{{ \Carbon\Carbon::parse($prod->exp_date)->format('d/m/Y') }}</strong>
                                                    @endif
                                                    @if($prod->po_ifl_no)
                                                        &bull; PO: <strong style="color: #334155; font-family: monospace;">{{ $prod->po_ifl_no }}</strong>
                                                    @endif
                                                </span>
                                            </div>
                                            <a href="{{ route('produksi.show', $prod->produksi_id) }}" class="prod-sub-detail-link">Buka detail dokumen &rarr;</a>
                                        </div>

                                        <table class="prod-detail-subtable">
                                            <thead>
                                                <tr>
                                                    <th>Varian Produk (WIP)</th>
                                                    <th style="width: 95px; text-align: center;">Grade</th>
                                                    <th style="width: 170px;">No. Batch</th>
                                                    <th style="width: 165px; text-align: right;">Output Fisik</th>
                                                    <th style="width: 165px; text-align: right;">Masuk Gudang</th>
                                                    <th style="width: 165px; text-align: right;">Selisih / Status</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @forelse($prod->details as $item)
                                                    @php
                                                        $barang = $item->barang;
                                                        $satuanNm = strtoupper(trim($item->satuan_cd ?: ($barang?->satuan?->satuan_nm ?? 'KG')));
                                                        $qtyTampil = $item->qty_hasil > 0 ? (float) $item->qty_hasil : (float) $item->qty_kg;
                                                        $qtyKg = (float) $item->qty_kg;
                                                        $isDifferentUnit = ($satuanNm !== 'KG' && $satuanNm !== '') && abs($qtyTampil - $qtyKg) > 0.001;

                                                        $vItemSts = $item->verif_status ?? 'VERIFIED';
                                                        $selisihItem = (float) ($item->selisih_qty ?? 0);
                                                        $qtySetorBase = $qtyTampil > 0 ? $qtyTampil : $qtyKg;
                                                        $ratioKg = ($qtySetorBase > 0 && $qtyKg > 0) ? ($qtyKg / $qtySetorBase) : 1;
                                                        $qtyMasukGdgKg = $item->qty_terima_gudang !== null
                                                            ? round((float) $item->qty_terima_gudang * $ratioKg, 2)
                                                            : $qtyKg;
                                                        $itemBatchLabel = $item->batch_no ?: ($isPendingBatch ? '-' : $prod->batch_wip_no);
                                                    @endphp
                                                    <tr>
                                                        <td>
                                                            <span style="font-weight: 700; color: #0f172a; margin-right: 0.35rem;">{{ $barang?->barang_nm ?? '-' }}</span>
                                                            @if($barang?->barang_cd)
                                                                <span style="font-size: 0.7rem; background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; padding: 0.06rem 0.42rem; border-radius: 4px; font-weight: 600; font-family: monospace;">{{ $barang->barang_cd }}</span>
                                                            @endif
                                                        </td>
                                                        <td style="text-align: center;">
                                                            @php
                                                                $itemGradeUp = strtoupper(trim((string) ($item->grade_cd ?: 'RILIS')));
                                                                if ($itemGradeUp === 'KW1') $itemGradeUp = 'RILIS';
                                                                $itemGradeStyle = $itemGradeUp === 'AFKIR'
                                                                    ? 'background: #fef2f2; color: #b91c1c; border: 1px solid #fecaca;'
                                                                    : ($itemGradeUp === 'KW2'
                                                                        ? 'background: #fef3c7; color: #92400e; border: 1px solid #fde68a;'
                                                                        : 'background: #f0fdf4; color: #166534; border: 1px solid #bbf7d0;');
                                                                $itemGradeLabel = $itemGradeUp === 'KW2' ? 'KW 2' : $itemGradeUp;
                                                            @endphp
                                                            <span style="display: inline-block; font-size: 0.68rem; padding: 0.08rem 0.45rem; border-radius: 4px; font-weight: 700; white-space: nowrap; {{ $itemGradeStyle }}">{{ $itemGradeLabel }}</span>
                                                        </td>
                                                        <td>
                                                            <span class="prod-sub-batch-pill">{{ $itemBatchLabel }}</span>
                                                        </td>
                                                        <td style="text-align: right; font-variant-numeric: tabular-nums; font-weight: 700; color: #0f172a;">
                                                            @if($isDifferentUnit)
                                                                {{ number_format($qtyTampil, 0, ',', '.') }} {{ $satuanNm }}
                                                                <span style="font-size: 0.74rem; color: #64748b; font-weight: 500;">({{ number_format($qtyKg, 2, ',', '.') }} Kg)</span>
                                                            @else
                                                                {{ number_format($qtyKg, 2, ',', '.') }} <span style="font-weight: 600; color: #475569;">Kg</span>
                                                            @endif
                                                        </td>
                                                        <td style="text-align: right; font-variant-numeric: tabular-nums;">
                                                            @if($vItemSts !== 'VERIFIED')
                                                                <span style="font-size: 0.76rem; color: #92400e; font-weight: 600;">Belum masuk stok</span>
                                                            @else
                                                                <span style="font-weight: 700; color: #0f172a;">{{ number_format($qtyMasukGdgKg, 2, ',', '.') }}</span> <span style="font-weight: 600; color: #475569;">Kg</span>
                                                            @endif
                                                        </td>
                                                        <td style="text-align: right; font-variant-numeric: tabular-nums;">
                                                            @if($vItemSts === 'VERIFIED' && abs($selisihItem) > 0.0001)
                                                                <span style="font-size: 0.78rem; font-weight: 700; color: {{ $selisihItem < 0 ? '#c2410c' : '#0369a1' }};" title="{{ $item->verif_catatan ?: 'Selisih penerimaan gudang' }}">
                                                                    {{ $selisihItem > 0 ? '+' : '' }}{{ number_format($selisihItem, 2, ',', '.') }} Kg
                                                                </span>
                                                            @elseif($vItemSts === 'VERIFIED')
                                                                <span style="font-size: 0.78rem; color: #047857; font-weight: 600;">Sesuai</span>
                                                            @else
                                                                <span style="font-size: 0.78rem; color: #94a3b8;">-</span>
                                                            @endif
                                                        </td>
                                                    </tr>
                                                @empty
                                                    <tr>
                                                        <td colspan="6" style="text-align: center; color: #94a3b8; font-style: italic; padding: 0.85rem;">
                                                            Tidak ada rincian output
                                                        </td>
                                                    </tr>
                                                @endforelse
                                            </tbody>
                                        </table>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" style="text-align: center; padding: 2.5rem; color: #64748b;">
                                    <div style="font-size: 0.95rem; font-weight: 700; color: #334155;">Belum Ada Data Transaksi Produksi</div>
                                    <div style="font-size: 0.8rem; margin-top: 0.25rem;">Gunakan tombol <strong>+ Catat Hasil Produksi</strong> di atas untuk menambahkan data.</div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- PAGINASI TABEL DOKUMEN (MODEL MODERN MONOKROM SERAGAM PORTAL PIMPINAN) --}}
            @if ($produksiList->total() > 0)
                @php
                    $curPerPage = (int) ($perPage ?? request('per_page', 10));
                    $baseQuery = request()->except(['page', 'per_page']);
                    $curPage = $produksiList->currentPage();
                    $lastPg = $produksiList->lastPage();
                    $pgStart = max(1, $curPage - 1);
                    $pgEnd = min($lastPg, $curPage + 1);
                    if ($curPage <= 2) {
                        $pgEnd = min($lastPg, 4);
                    }
                    if ($curPage >= $lastPg - 1) {
                        $pgStart = max(1, $lastPg - 3);
                    }
                @endphp
                <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.75rem; padding: 0.85rem 1.25rem; background: #ffffff; border-top: 1px solid #e2e8f0;">
                    <div style="display: flex; align-items: center; gap: 0.65rem; flex-wrap: wrap; font-size: 0.8125rem; color: #64748b;">
                        <span>
                            Menampilkan <strong style="color: #0f172a;">{{ $produksiList->firstItem() ?? 0 }}&ndash;{{ $produksiList->lastItem() ?? 0 }}</strong> dari <strong style="color: #0f172a;">{{ number_format($produksiList->total(), 0, ',', '.') }}</strong> dokumen
                        </span>
                        <span style="display: inline-flex; align-items: center; gap: 0.4rem;">
                            <span>Baris:</span>
                            <select aria-label="Jumlah baris per halaman" onchange="window.location.href = this.value" style="height: 30px; padding: 0 0.55rem; font-size: 0.8rem; font-weight: 700; color: #0f172a; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 7px; cursor: pointer; outline: none;">
                                @foreach ([10, 25, 50] as $optPerPage)
                                    <option value="{{ request()->url() . '?' . http_build_query(array_merge($baseQuery, ['per_page' => $optPerPage, 'page' => 1])) }}" {{ $curPerPage === $optPerPage ? 'selected' : '' }}>
                                        {{ $optPerPage }}
                                    </option>
                                @endforeach
                            </select>
                        </span>
                    </div>

                    <div style="display: inline-flex; align-items: center; gap: 0.3rem;">
                        @if ($produksiList->onFirstPage())
                            <span aria-disabled="true" style="width: 30px; height: 30px; display: inline-flex; align-items: center; justify-content: center; border-radius: 7px; border: 1px solid #f1f5f9; background: #ffffff; color: #cbd5e1; font-size: 0.85rem; cursor: not-allowed;">&lsaquo;</span>
                        @else
                            <a href="{{ $produksiList->appends(request()->query())->previousPageUrl() }}" rel="prev" aria-label="Sebelumnya" style="width: 30px; height: 30px; display: inline-flex; align-items: center; justify-content: center; border-radius: 7px; border: 1px solid #e2e8f0; background: #ffffff; color: #334155; font-size: 0.85rem; text-decoration: none;">&lsaquo;</a>
                        @endif

                        @if ($pgStart > 1)
                            <a href="{{ $produksiList->appends(request()->query())->url(1) }}" style="min-width: 30px; height: 30px; padding: 0 0.45rem; display: inline-flex; align-items: center; justify-content: center; border-radius: 7px; border: 1px solid #e2e8f0; background: #ffffff; color: #334155; font-size: 0.8rem; font-weight: 600; text-decoration: none;">1</a>
                            @if ($pgStart > 2)
                                <span style="padding: 0 0.25rem; color: #94a3b8; font-size: 0.8rem;">&hellip;</span>
                            @endif
                        @endif

                        @for ($pg = $pgStart; $pg <= $pgEnd; $pg++)
                            @if ($pg == $curPage)
                                <span style="min-width: 30px; height: 30px; padding: 0 0.45rem; display: inline-flex; align-items: center; justify-content: center; border-radius: 7px; border: 1px solid #0f172a; background: #0f172a; color: #ffffff; font-size: 0.8rem; font-weight: 700;">{{ $pg }}</span>
                            @else
                                <a href="{{ $produksiList->appends(request()->query())->url($pg) }}" style="min-width: 30px; height: 30px; padding: 0 0.45rem; display: inline-flex; align-items: center; justify-content: center; border-radius: 7px; border: 1px solid #e2e8f0; background: #ffffff; color: #334155; font-size: 0.8rem; font-weight: 600; text-decoration: none;">{{ $pg }}</a>
                            @endif
                        @endfor

                        @if ($pgEnd < $lastPg)
                            @if ($pgEnd < $lastPg - 1)
                                <span style="padding: 0 0.25rem; color: #94a3b8; font-size: 0.8rem;">&hellip;</span>
                            @endif
                            <a href="{{ $produksiList->appends(request()->query())->url($lastPg) }}" style="min-width: 30px; height: 30px; padding: 0 0.45rem; display: inline-flex; align-items: center; justify-content: center; border-radius: 7px; border: 1px solid #e2e8f0; background: #ffffff; color: #334155; font-size: 0.8rem; font-weight: 600; text-decoration: none;">{{ $lastPg }}</a>
                        @endif

                        @if ($produksiList->hasMorePages())
                            <a href="{{ $produksiList->appends(request()->query())->nextPageUrl() }}" rel="next" aria-label="Berikutnya" style="width: 30px; height: 30px; display: inline-flex; align-items: center; justify-content: center; border-radius: 7px; border: 1px solid #e2e8f0; background: #ffffff; color: #334155; font-size: 0.85rem; text-decoration: none;">&rsaquo;</a>
                        @else
                            <span aria-disabled="true" style="width: 30px; height: 30px; display: inline-flex; align-items: center; justify-content: center; border-radius: 7px; border: 1px solid #f1f5f9; background: #ffffff; color: #cbd5e1; font-size: 0.85rem; cursor: not-allowed;">&rsaquo;</span>
                        @endif
                    </div>
                </div>
            @endif
    </div>

{{-- MODALS PARTIALS --}}
@include('produksi.partials.modal-import-hasil')
@include('produksi.partials.modal-delete-confirm')

@push('scripts')
    <script src="{{ asset('js/produksi/produksi-index.js') }}?v={{ filemtime(public_path('js/produksi/produksi-index.js')) }}"></script>
@endpush
@include('penjualan.partials.modal-preview-pdf')
@endsection

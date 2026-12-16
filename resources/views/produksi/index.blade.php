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

    {{-- ═════════════════════════════════════════════════════════════
         NAVIGASI 3 TAB UTAMA: 1. SEMUA LOKASI PRODUKSI | 2. PT MIRASA FOOD INDUSTRY | 3. CV BAHTERA MANDIRI BERSAMA
         ═════════════════════════════════════════════════════════════ --}}
    <div style="margin-bottom: 1.25rem;">
        <div style="display: inline-flex; gap: 0.25rem; background: #f1f5f9; padding: 0.25rem; border-radius: 8px; border: 1px solid #e2e8f0; flex-wrap: wrap;">
            <a href="{{ route('produksi.index', array_merge(request()->except('pabrik', 'page'), ['pabrik' => 'ALL'])) }}" 
               class="pabrik-tab-btn {{ ($pabrikFilter ?? 'ALL') === 'ALL' ? 'pabrik-tab-active' : 'pabrik-tab-inactive' }}"
               style="padding: 0.45rem 1.05rem; font-size: 0.825rem; border-radius: 6px; text-decoration: none; display: inline-flex; align-items: center; gap: 0.5rem;">
                <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                <span>1. Semua Lokasi Produksi</span>
                <span style="font-size: 0.7rem; background: {{ ($pabrikFilter ?? 'ALL') === 'ALL' ? '#0f172a' : '#e2e8f0' }}; color: {{ ($pabrikFilter ?? 'ALL') === 'ALL' ? '#ffffff' : '#475569' }}; padding: 0.15rem 0.55rem; border-radius: 9999px; font-weight: 700;">
                    {{ $countTotalAll ?? $totalCount }} Dokumen
                </span>
            </a>

            <a href="{{ route('produksi.index', array_merge(request()->except('pabrik', 'page'), ['pabrik' => 'MFI'])) }}" 
               class="pabrik-tab-btn {{ in_array(($pabrikFilter ?? 'ALL'), ['MFI', 'BARAT']) ? 'pabrik-tab-active' : 'pabrik-tab-inactive' }}"
               style="padding: 0.45rem 1.05rem; font-size: 0.825rem; border-radius: 6px; text-decoration: none; display: inline-flex; align-items: center; gap: 0.5rem;">
                <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                <span>2. PT Mirasa Food Industry</span>
                <span style="font-size: 0.7rem; background: {{ in_array(($pabrikFilter ?? 'ALL'), ['MFI', 'BARAT']) ? '#0f172a' : '#e2e8f0' }}; color: {{ in_array(($pabrikFilter ?? 'ALL'), ['MFI', 'BARAT']) ? '#ffffff' : '#475569' }}; padding: 0.15rem 0.55rem; border-radius: 9999px; font-weight: 700;">
                    {{ $countTotalMfi ?? $countTotalBarat ?? 0 }} Dokumen
                </span>
            </a>

            <a href="{{ route('produksi.index', array_merge(request()->except('pabrik', 'page'), ['pabrik' => 'BMB'])) }}" 
               class="pabrik-tab-btn {{ in_array(($pabrikFilter ?? 'ALL'), ['BMB', 'TIMUR']) ? 'pabrik-tab-active' : 'pabrik-tab-inactive' }}"
               style="padding: 0.45rem 1.05rem; font-size: 0.825rem; border-radius: 6px; text-decoration: none; display: inline-flex; align-items: center; gap: 0.5rem;">
                <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                <span>3. CV Bahtera Mandiri Bersama</span>
                <span style="font-size: 0.7rem; background: {{ in_array(($pabrikFilter ?? 'ALL'), ['BMB', 'TIMUR']) ? '#0f172a' : '#e2e8f0' }}; color: {{ in_array(($pabrikFilter ?? 'ALL'), ['BMB', 'TIMUR']) ? '#ffffff' : '#475569' }}; padding: 0.15rem 0.55rem; border-radius: 9999px; font-weight: 700;">
                    {{ $countTotalBmb ?? $countTotalTimur ?? 0 }} Dokumen
                </span>
            </a>
        </div>
    </div>

    {{-- 3 KARTU METRIK EKSEKUTIF (SUBTOTAL & STOK PRODUKSI LANGSUNG TERBACA DI ATAS) --}}
    <div class="executive-stat-grid" id="produksiMetricGrid">
        {{-- METRIK 1: TOTAL DOKUMEN / RINCIAN --}}
        <div class="executive-stat-card">
            <div class="executive-stat-card-header">
                <div>
                    <span class="executive-stat-label">{{ $statLabel }}</span>
                    <div class="executive-stat-value">
                        {{ number_format($totalCount, 0, ',', '.') }} <span style="font-size: 0.85rem; font-weight: 600; color: #64748b;">{{ $statUnit }}</span>
                    </div>
                </div>
                <div class="executive-stat-icon-box" style="background: #f1f5f9; color: #475569;">
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                </div>
            </div>
            <div class="executive-stat-subtext">
                {{ $statSubtext }}
            </div>
        </div>

        {{-- METRIK 2: TOTAL BERAT BERSIH --}}
        <div class="executive-stat-card">
            <div class="executive-stat-card-header">
                <div>
                    <span class="executive-stat-label">Total Berat Hasil</span>
                    <div class="executive-stat-value">
                        {{ number_format($pageTotalBeratKg, 2, ',', '.') }} <span style="font-size: 0.85rem; font-weight: 600; color: #64748b;">kg</span>
                    </div>
                </div>
                <div class="executive-stat-icon-box" style="background: #f1f5f9; color: #475569;">
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 6l3 1m0 0l-3 9a5.002 5.002 0 006.001 0M6 7l3 9M6 7l6-2m6 2l3-1m-3 1l-3 9a5.002 5.002 0 006.001 0M18 7l3 9m-3-9l-6-2m0-2v2m0 16V5m0 16H9m3 0h3"/></svg>
                </div>
            </div>
            <div class="executive-stat-subtext">
                Akumulasi berat bersih output WIP
            </div>
        </div>

        {{-- METRIK 3: SISA STOK FISIK --}}
        <div class="executive-stat-card">
            <div class="executive-stat-card-header">
                <div>
                    <span class="executive-stat-label">Sisa Stok Fisik</span>
                    <div class="executive-stat-value">
                        {{ number_format($pageTotalSisaStok, 2, ',', '.') }} <span style="font-size: 0.85rem; font-weight: 600; color: #64748b;">kg</span>
                    </div>
                </div>
                <div class="executive-stat-icon-box" style="background: #f1f5f9; color: #475569;">
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                </div>
            </div>
            <div class="executive-stat-subtext">
                Stok fisik WIP belum dikemas
            </div>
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
        $sc = $statusCounts ?? ['ALL' => $totalCount, 'BELUM_VERIF' => 0, 'REVISI' => 0, 'POSTED' => 0];
        $hasAnyFilter = !empty(request('search')) || !empty($curDari) || !empty($curSampai) || !empty($curStatus);
    @endphp
    <div class="card" style="margin-bottom: 1.25rem; overflow: hidden;">
        <div class="po-control-bar">
            {{-- Tabs Status Verifikasi Row --}}
            <div class="po-tabs-row">
                <div class="po-status-pills">
                    @foreach([
                        ['key' => '',            'label' => 'Semua',            'count' => $sc['ALL'] ?? 0,         'badgeClass' => ''],
                        ['key' => 'BELUM_VERIF', 'label' => 'Belum Verifikasi', 'count' => $sc['BELUM_VERIF'] ?? 0, 'badgeClass' => (($sc['BELUM_VERIF'] ?? 0) > 0 ? 'badge-amber-alert' : 'badge-amber')],
                        ['key' => 'REVISI',      'label' => 'Perlu Cek Ulang',  'count' => $sc['REVISI'] ?? 0,      'badgeClass' => (($sc['REVISI'] ?? 0) > 0 ? 'badge-red-alert' : '')],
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
                <input type="hidden" name="pabrik" value="{{ $pabrikFilter ?? 'ALL' }}">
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

                <select class="po-select-control" onchange="applyQuickPeriode(this.value)" title="Periode Cepat">
                    <option value="all" {{ $curPeriode === 'all' ? 'selected' : '' }}>Semua Periode</option>
                    <option value="today" {{ $curPeriode === 'today' ? 'selected' : '' }}>Hari Ini</option>
                    <option value="7d" {{ $curPeriode === '7d' ? 'selected' : '' }}>7 Hari Terakhir</option>
                    <option value="month" {{ $curPeriode === 'month' ? 'selected' : '' }}>Bulan Ini</option>
                    @if($curPeriode === 'custom')
                        <option value="custom" selected>Rentang Kustom</option>
                    @endif
                </select>

                <input type="date" name="tgl_dari" id="filterTglDari" class="po-date-control" value="{{ request('tgl_dari') }}" title="Tanggal Dari">
                <input type="date" name="tgl_sampai" id="filterTglSampai" class="po-date-control" value="{{ request('tgl_sampai') }}" title="Tanggal Sampai">

                <a href="{{ route('produksi.index', ['pabrik' => $pabrikFilter ?? 'ALL']) }}" class="btn-po-reset">Reset</a>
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

                    if (nextTable) tableCard.innerHTML = nextTable.innerHTML;
                    if (metricGrid && nextMetrics) metricGrid.innerHTML = nextMetrics.innerHTML;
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
            if (tglDari) tglDari.addEventListener('change', runLiveSearch);
            if (tglSampai) tglSampai.addEventListener('change', runLiveSearch);
            filterForm.addEventListener('submit', function (e) {
                e.preventDefault();
                runLiveSearch();
            });
        })();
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
                    <span>Total Berat Bersih Halaman:</span>
                    <strong style="font-size: 0.9rem; font-family: monospace;">{{ number_format($pageTotalBeratKg, 2, ',', '.') }} kg</strong>
                </span>
            </div>
        </div>
            {{-- VIEW 1: DAFTAR DOKUMEN PRODUKSI (STANDAR MANUFAKTUR ERP - 1 BARIS PER NOMOR PRODUKSI) --}}
            <div style="overflow-x: auto;">
                <table class="table-prod-main">
                    <thead>
                        <tr>
                            <th style="padding: 0.75rem 1rem; width: 45px; text-align: center;">No</th>
                            <th style="padding: 0.75rem 1rem; min-width: 180px;">Dokumen &amp; Tanggal</th>
                            <th style="padding: 0.75rem 1rem; min-width: 150px;">Gudang Simpan</th>
                            <th style="padding: 0.75rem 0.85rem; min-width: 480px;">
                                <div class="prod-item-header-grid">
                                    <span class="sub-col-title">Varian Produk (WIP)</span>
                                    <span class="sub-col-title">Output Fisik</span>
                                    <span class="sub-col-title">Masuk Gudang</span>
                                </div>
                            </th>
                            <th style="padding: 0.75rem 0.75rem; width: 140px; min-width: 130px; text-align: center;">Total Output</th>
                            <th style="padding: 0.75rem 1rem; width: 105px; text-align: right;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($produksiList as $idx => $prod)
                            @php
                                $menuId = 'menu-prod-' . $prod->produksi_id;
                                $isPendingBatch = in_array(strtoupper(trim($prod->batch_wip_no ?? '')), ['BELUM TERBIT', 'PENDING', '-']) || empty($prod->batch_wip_no);
                                $isReworkDoc = str_contains(strtoupper($prod->lini_produksi ?? ''), 'SORTIR') || str_contains(strtoupper($prod->lini_produksi ?? ''), 'REWORK');
                                $liniClean = trim(str_ireplace('PRODUKSI', '', $prod->lini_produksi ?? ''));
                                $totalDocKg = (float) $prod->details->sum('qty_kg');
                            @endphp
                            <tr class="prod-main-row">
                                {{-- 1. NO --}}
                                <td style="padding: 0.75rem 1rem; text-align: center; color: #64748b; font-size: 0.85rem; vertical-align: top;">
                                    {{ $produksiList->firstItem() + $idx }}
                                </td>

                                {{-- 2. DOKUMEN & TANGGAL --}}
                                <td style="padding: 0.65rem 0.85rem; vertical-align: top;">
                                    <div style="display: flex; align-items: center; gap: 0.35rem; flex-wrap: wrap;">
                                        <a href="{{ route('produksi.show', $prod->produksi_id) }}" 
                                           class="prod-doc-title"
                                           title="Klik untuk melihat detail SPK dokumen produksi ini">
                                            {{ $prod->produksi_no }}
                                        </a>
                                        @if($isReworkDoc)
                                            <span class="badge-rework-tag">REWORK</span>
                                        @endif
                                        @if(in_array(strtoupper($prod->lokasi_pabrik ?? 'MFI'), ['BMB', 'CV-BMB', 'BAHTERA', 'TIMUR']))
                                            <span style="font-size: 0.7rem; background: #ede9fe; color: #6d28d9; border: 1px solid #c4b5fd; padding: 0.08rem 0.4rem; border-radius: 4px; font-weight: 800;">BMB</span>
                                        @else
                                            <span style="font-size: 0.7rem; background: #e0f2fe; color: #0369a1; border: 1px solid #7dd3fc; padding: 0.08rem 0.4rem; border-radius: 4px; font-weight: 800;">MFI</span>
                                        @endif
                                        @if($prod->status_cd === 'PENDING_VERIF')
                                            <span style="font-size: 0.7rem; background: #f59e0b; color: #ffffff; border: 1px solid #d97706; padding: 0.08rem 0.45rem; border-radius: 4px; font-weight: 800;">Menunggu Gudang</span>
                                        @elseif($prod->status_cd === 'PARTIAL_VERIF')
                                            <span style="font-size: 0.7rem; background: #eff6ff; color: #1d4ed8; border: 1px solid #93c5fd; padding: 0.08rem 0.45rem; border-radius: 4px; font-weight: 700;">Verif Sebagian</span>
                                        @elseif($prod->status_cd === 'POSTED')
                                            <span style="font-size: 0.7rem; background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; padding: 0.08rem 0.45rem; border-radius: 4px; font-weight: 700;">Terverifikasi</span>
                                        @endif
                                    </div>
                                    <div class="prod-doc-meta">
                                        <span>{{ \Carbon\Carbon::parse($prod->produksi_tgl)->format('d/m/Y') }}</span>
                                        @if($prod->shift_cd)
                                            <span>&bull;</span>
                                            <span>Shift {{ $prod->shift_cd }}</span>
                                        @endif
                                        @if($liniClean)
                                            <span>&bull;</span>
                                            <span>{{ $liniClean }}</span>
                                        @endif
                                    </div>
                                    @php
                                        $rawCreatorIdx = $prod->created_by;
                                        $creatorNameIdx = (is_numeric($rawCreatorIdx) && isset($creatorMap[(int) $rawCreatorIdx]))
                                            ? $creatorMap[(int) $rawCreatorIdx]
                                            : ($rawCreatorIdx ?: 'Operator');
                                    @endphp
                                    <div style="font-size: 0.78rem; color: #64748b; margin-top: 0.2rem;">
                                        Input: <strong style="color: #334155; font-weight: 600;">{{ $creatorNameIdx }}</strong>
                                    </div>
                                    @if($prod->po_ifl_no)
                                        <div class="prod-doc-po">
                                            PO: <span>{{ $prod->po_ifl_no }}</span>
                                        </div>
                                    @endif
                                </td>

                                {{-- 3. GUDANG SIMPAN & BATCH UTAMA --}}
                                <td style="padding: 0.65rem 0.85rem; vertical-align: top;">
                                    <div class="prod-gdg-title">
                                        {{ $prod->gudang?->gudang_nm ?? '-' }}
                                    </div>
                                    <div style="margin-top: 0.35rem;">
                                        @if($isPendingBatch)
                                            <span style="display: inline-block; font-size: 0.74rem; padding: 0.14rem 0.48rem; background: #f1f5f9; color: #475569; border: 1px solid #cbd5e1; border-radius: 4px; font-weight: 700;" title="Nomor batch persediaan belum diterbitkan">
                                                BATCH BELUM TERBIT
                                            </span>
                                        @else
                                            <span class="prod-batch-chip">
                                                Batch: {{ $prod->batch_wip_no }}
                                            </span>
                                        @endif
                                    </div>
                                    @if($prod->exp_date)
                                        <div class="prod-exp-date">
                                            Exp: {{ \Carbon\Carbon::parse($prod->exp_date)->format('d/m/Y') }}
                                        </div>
                                    @endif
                                </td>

                                {{-- 4. RINCIAN HASIL OLAHAN FISIK (FORMAT LIST BERSIH, TERSTRUKTUR & NYAMAN DIBACA) --}}
                                <td style="padding: 0.5rem 0.85rem; vertical-align: top;">
                                    <div class="prod-item-list">
                                        @forelse($prod->details as $item)
                                            @php
                                                $barang = $item->barang;
                                                $satuanNm = strtoupper(trim($item->satuan_cd ?: ($barang?->satuan?->satuan_nm ?? 'KG')));
                                                $qtyTampil = $item->qty_hasil > 0 ? (float) $item->qty_hasil : (float) $item->qty_kg;
                                                $qtyKg = (float) $item->qty_kg;
                                                $sisaStok = (float) ($item->sisa_stok ?? $item->qty_kg);
                                                $isDifferentUnit = ($satuanNm !== 'KG' && $satuanNm !== '') && abs($qtyTampil - $qtyKg) > 0.001;
                                            @endphp
                                            <div class="prod-item-row">
                                                {{-- KOLOM 1: NAMA BARANG & KODE (RATA KIRI) --}}
                                                <div class="prod-item-left">
                                                    <span class="prod-item-name">{{ $barang?->barang_nm ?? '-' }}</span>
                                                    @if($barang?->barang_cd)
                                                        <span class="prod-item-code">{{ $barang->barang_cd }}</span>
                                                    @endif
                                                    @if(!empty($item->batch_no) && $item->batch_no !== $prod->batch_wip_no)
                                                        <span class="prod-item-batch">B: {{ $item->batch_no }}</span>
                                                    @endif
                                                </div>

                                                {{-- KOLOM 2: OUTPUT FISIK (RATA KIRI) --}}
                                                <div class="prod-item-qty">
                                                    @if($isDifferentUnit)
                                                        <strong>{{ number_format($qtyTampil, 0, ',', '.') }}</strong>
                                                        <span class="unit-text">{{ $satuanNm }}</span>
                                                        <span class="kg-alt">({{ number_format($qtyKg, 2, ',', '.') }} kg)</span>
                                                    @else
                                                        <strong>{{ number_format($qtyKg, 2, ',', '.') }}</strong>
                                                        <span class="unit-text">kg</span>
                                                    @endif
                                                </div>

                                                {{-- KOLOM 3: MASUK GUDANG (RATA KIRI) --}}
                                                <div class="prod-item-stock">
                                                    @php
                                                        $vItemSts = $item->verif_status ?? 'VERIFIED';
                                                        $selisihItem = (float) ($item->selisih_qty ?? 0);
                                                        $qtySetorBase = $qtyTampil > 0 ? $qtyTampil : $qtyKg;
                                                        $ratioKg = ($qtySetorBase > 0 && $qtyKg > 0) ? ($qtyKg / $qtySetorBase) : 1;
                                                        $qtyMasukGdgKg = $item->qty_terima_gudang !== null
                                                            ? round((float) $item->qty_terima_gudang * $ratioKg, 2)
                                                            : $qtyKg;
                                                    @endphp
                                                    @if($vItemSts === 'REVISI')
                                                        <span style="font-size: 0.78rem; color: #b91c1c; font-weight: 600;">Perlu cek ulang</span>
                                                    @elseif($vItemSts === 'PENDING')
                                                        <span style="font-size: 0.78rem; color: #92400e; font-weight: 600;">Belum masuk stok</span>
                                                    @else
                                                        <span class="badge-stock-pill" title="{{ abs($selisihItem) > 0.0001 ? ('Selisih gudang: ' . ($selisihItem > 0 ? '+' : '') . number_format($selisihItem, 2, ',', '.') . ($item->verif_catatan ? ' — ' . $item->verif_catatan : '')) : 'Jumlah yang diverifikasi masuk ke gudang (kg)' }}">
                                                            {{ number_format($qtyMasukGdgKg, 1, ',', '.') }} kg
                                                        </span>
                                                        @if(abs($selisihItem) > 0.0001)
                                                            <span style="font-size: 0.78rem; font-weight: 600; color: {{ $selisihItem < 0 ? '#b91c1c' : '#0369a1' }}; margin-left: 0.35rem; white-space: nowrap;" title="{{ $item->verif_catatan ?: 'Selisih penerimaan gudang' }}">
                                                                Selisih {{ $selisihItem > 0 ? '+' : '' }}{{ number_format($selisihItem, 1, ',', '.') }} kg
                                                            </span>
                                                        @endif
                                                    @endif
                                                </div>
                                            </div>
                                        @empty
                                            <div style="color: #94a3b8; font-style: italic; font-size: 0.8rem; padding: 0.25rem 0;">
                                                Tidak ada rincian output
                                            </div>
                                        @endforelse
                                    </div>
                                </td>

                                {{-- 5. TOTAL OUTPUT DOKUMEN --}}
                                <td style="padding: 0.65rem 0.75rem; width: 150px; text-align: center; vertical-align: top;">
                                    <div class="prod-total-kg" style="text-align: center;">
                                        {{ number_format($totalDocKg, 2, ',', '.') }} <span class="prod-total-unit">kg</span>
                                    </div>
                                    <small class="prod-total-count" style="display: block; text-align: center;">
                                        {{ $prod->details->count() }} jenis output
                                    </small>
                                    @php
                                        $verifiedDetailsDoc = $prod->details->where('verif_status', 'VERIFIED');
                                        $docSelisih = (float) $verifiedDetailsDoc->sum('selisih_qty');
                                        $docMasukGdgKg = (float) $verifiedDetailsDoc->sum(function ($d) {
                                            $qSetor = $d->qty_hasil > 0 ? (float) $d->qty_hasil : (float) $d->qty_kg;
                                            $qTerima = $d->qty_terima_gudang !== null ? (float) $d->qty_terima_gudang : $qSetor;
                                            $ratio = ($qSetor > 0 && (float) $d->qty_kg > 0) ? ((float) $d->qty_kg / $qSetor) : 1;
                                            return round($qTerima * $ratio, 2);
                                        });
                                    @endphp
                                    @if(abs($docSelisih) > 0.0001)
                                        <div style="border-top: 1px dashed #cbd5e1; margin-top: 0.4rem; padding-top: 0.35rem; text-align: center;">
                                            <div style="font-size: 0.68rem; color: #64748b; line-height: 1.2;">Masuk Gudang</div>
                                            <div style="font-size: 0.85rem; font-weight: 700; color: #0f172a; line-height: 1.3; font-variant-numeric: tabular-nums;">
                                                {{ number_format($docMasukGdgKg, 2, ',', '.') }} <span class="prod-total-unit">kg</span>
                                            </div>
                                        </div>
                                    @endif
                                </td>

                                {{-- 6. TOMBOL AKSI TERPADU (1 KALI PER DOKUMEN) --}}
                                <td style="padding: 0.65rem 0.85rem; text-align: right; position: relative; vertical-align: top;">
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

                                        @if(Auth::user()->canCreateProduksi() && (in_array($prod->batch_wip_no, ['BELUM TERBIT', 'PENDING']) || empty($prod->batch_wip_no)))
                                            <button type="button" 
                                                    class="action-dropdown-item" 
                                                    onclick="openAssignBatchModal({{ $prod->produksi_id }}, '{{ $prod->produksi_no }}', {{ (int) $prod->qty_karton }})">
                                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/></svg>
                                                <span>Terbitkan Nomor Batch</span>
                                            </button>
                                        @endif

                                        <div class="action-dropdown-divider"></div>
                                        <button type="button" class="action-dropdown-item danger-item" onclick="openDeleteProduksiModal({{ $prod->produksi_id }}, '{{ $prod->produksi_no }}', '{{ \Carbon\Carbon::parse($prod->produksi_tgl)->format('d/m/Y') }}', '{{ $prod->shift_cd }}', '{{ $prod->batch_wip_no }}')">
                                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                            <span>Hapus Produksi</span>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" style="text-align: center; padding: 2.5rem; color: #64748b;">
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
@include('produksi.partials.modal-assign-batch')

@push('scripts')
    <script src="{{ asset('js/produksi/produksi-index.js') }}?v={{ filemtime(public_path('js/produksi/produksi-index.js')) }}"></script>
@endpush
@endsection

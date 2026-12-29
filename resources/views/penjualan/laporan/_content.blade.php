@php
    $baseRoute = $baseRoute ?? 'penjualan.laporan.index';
    $isExecutive = $isExecutive ?? false;
    $activeTab = in_array($tab, ['pelanggan', 'transaksi'], true) ? $tab : 'ringkasan';
    $nonPoOmzet = ($metrics['direct_omzet'] ?? 0) + ($metrics['bp_omzet'] ?? 0);
    $nonPoPct = round(($metrics['direct_pct'] ?? 0) + ($metrics['bp_pct'] ?? 0), 1);

    $activeTotalCount = match ($activeTab) {
        'pelanggan' => $salesByCustomer->total(),
        'transaksi' => $transactions->total(),
        default     => $salesByProduct->total(),
    };
    $activeTotalUnit = match ($activeTab) {
        'pelanggan' => 'pelanggan',
        'transaksi' => 'transaksi',
        default     => 'produk',
    };
@endphp

<div class="laporan-sales-container">

    {{-- HEADER & TOMBOL AKSI UTAMA --}}
    <div class="laporan-header-row">
        <div>
            <div class="laporan-kicker">{{ $isExecutive ? 'Monitoring & Audit Eksekutif' : 'Komersial & Penjualan' }}</div>
            <h1 class="laporan-title">Rekapitulasi &amp; Laporan Penjualan</h1>
            <p class="laporan-subtitle">
                Konsolidasi PO langganan, penjualan langsung, bahan penolong &amp; bumbu, serta posisi piutang &bull; Periode: <strong>{{ $dateInfo['label'] }}</strong>
            </p>
        </div>

        <div class="laporan-header-actions">
            <a href="{{ route('penjualan.laporan.export-excel', request()->query()) }}" class="btn-lap-pill-outline">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                <span>Export Excel</span>
            </a>
            <a href="{{ route('penjualan.laporan.export-pdf', request()->query()) }}" data-pdf-preview data-pdf-title="Rekapitulasi & Laporan Penjualan — {{ $dateInfo['label'] }}" target="_blank" rel="noopener" class="btn-lap-pill-outline">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                <span>Cetak Rekap (PDF)</span>
            </a>
        </div>
    </div>

    {{-- GLOBAL REPORT SCOPE TOOLBAR: PERIODE & SALURAN (RINGKAS TANPA CARD) --}}
    <form id="lapGlobalScopeForm" method="GET" action="{{ route($baseRoute) }}" class="lap-global-scope-bar">
        <div class="lap-global-scope-left">
            <select id="filterPreset" name="preset" class="lap-select-control" aria-label="Periode Waktu">
                <option value="all" {{ $dateInfo['preset'] === 'all' ? 'selected' : '' }}>Semua Periode</option>
                <option value="this_month" {{ $dateInfo['preset'] === 'this_month' ? 'selected' : '' }}>Bulan Ini</option>
                <option value="last_month" {{ $dateInfo['preset'] === 'last_month' ? 'selected' : '' }}>Bulan Lalu</option>
                <option value="this_quarter" {{ $dateInfo['preset'] === 'this_quarter' ? 'selected' : '' }}>Kuartal Ini</option>
                <option value="this_year" {{ $dateInfo['preset'] === 'this_year' ? 'selected' : '' }}>Tahun Ini</option>
                <option value="today" {{ $dateInfo['preset'] === 'today' ? 'selected' : '' }}>Hari Ini</option>
                <option value="yesterday" {{ $dateInfo['preset'] === 'yesterday' ? 'selected' : '' }}>Kemarin</option>
                <option value="this_week" {{ $dateInfo['preset'] === 'this_week' ? 'selected' : '' }}>Minggu Ini</option>
                <option value="custom" {{ $dateInfo['preset'] === 'custom' ? 'selected' : '' }}>Rentang Kustom</option>
            </select>

            <div id="customDateWrap" class="lap-date-range-group" style="display: inline-flex;">
                <input type="date" id="lapStartDate" name="start_date" value="{{ $dateInfo['start_date'] ?? '' }}" class="lap-date-input" title="Dari Tanggal" aria-label="Dari Tanggal">
                <span class="lap-date-sep">s/d</span>
                <input type="date" id="lapEndDate" name="end_date" value="{{ $dateInfo['end_date'] ?? '' }}" class="lap-date-input" title="Sampai Tanggal" aria-label="Sampai Tanggal">
            </div>

            <select id="filterChannel" name="channel" class="lap-select-control" aria-label="Saluran Penjualan">
                <option value="ALL" {{ $channel === 'ALL' ? 'selected' : '' }}>Semua Saluran</option>
                <option value="PO" {{ $channel === 'PO' ? 'selected' : '' }}>PO Langganan (B2B)</option>
                <option value="DIRECT" {{ $channel === 'DIRECT' ? 'selected' : '' }}>Penjualan Langsung</option>
                <option value="BAHAN_PENOLONG" {{ $channel === 'BAHAN_PENOLONG' ? 'selected' : '' }}>Bahan Penolong &amp; Bumbu</option>
            </select>

            @if ($channel !== 'ALL' || $dateInfo['preset'] === 'custom')
                <x-btn-reset :href="route($baseRoute, ['tab' => $activeTab])" label="Reset Cakupan" title="Reset Cakupan Laporan" />
            @endif
        </div>
    </form>

    {{-- 4 KARTU METRIK OPERASIONAL (STANDAR MONOKROM OBSIDIAN SLATE) --}}
    <div class="po-metrics-grid so-metrics-grid-4">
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
                <span class="po-metric-dots" aria-hidden="true">&bull;&bull;&bull;</span>
            </div>
            <div class="po-metric-value" style="font-size: 1.375rem;">Rp {{ number_format($metrics['total_omzet'], 0, ',', '.') }}</div>
            <div class="po-metric-footer">
                <strong>{{ number_format($metrics['total_transaksi'], 0, ',', '.') }}</strong> transaksi penjualan sah
            </div>
        </div>

        <div class="po-metric-card">
            <div class="po-metric-top">
                <div class="po-metric-header-left">
                    <span class="po-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                        </svg>
                    </span>
                    <span class="po-metric-label">PO Langganan (B2B)</span>
                </div>
                <span class="po-metric-dots" aria-hidden="true">&bull;&bull;&bull;</span>
            </div>
            <div class="po-metric-value" style="font-size: 1.375rem;">Rp {{ number_format($metrics['po_omzet'], 0, ',', '.') }}</div>
            <div class="po-metric-footer" style="display: flex; justify-content: space-between; align-items: center; gap: 0.5rem;">
                <span><strong>{{ number_format($metrics['po_count'], 0, ',', '.') }}</strong> pesanan PO</span>
                <span style="font-weight: 700; color: #0f172a;">{{ $metrics['po_pct'] }}%</span>
            </div>
        </div>

        <div class="po-metric-card">
            <div class="po-metric-top">
                <div class="po-metric-header-left">
                    <span class="po-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                        </svg>
                    </span>
                    <span class="po-metric-label">Langsung &amp; Bahan Penolong</span>
                </div>
                <span class="po-metric-dots" aria-hidden="true">&bull;&bull;&bull;</span>
            </div>
            <div class="po-metric-value" style="font-size: 1.375rem;">Rp {{ number_format($nonPoOmzet, 0, ',', '.') }}</div>
            <div class="po-metric-footer" style="display: flex; justify-content: space-between; align-items: center; gap: 0.5rem;">
                <span>{{ number_format($metrics['direct_count'], 0, ',', '.') }} Langsung &bull; {{ number_format($metrics['bp_count'] ?? 0, 0, ',', '.') }} Bumbu/BP</span>
                <span style="font-weight: 700; color: #0f172a;">{{ $nonPoPct }}%</span>
            </div>
        </div>

        <div class="po-metric-card">
            <div class="po-metric-top">
                <div class="po-metric-header-left">
                    <span class="po-metric-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                        </svg>
                    </span>
                    <span class="po-metric-label">Volume &amp; Sisa Piutang</span>
                </div>
                <span class="po-metric-dots" aria-hidden="true">&bull;&bull;&bull;</span>
            </div>
            <div class="po-metric-value" style="font-size: 1.375rem;">
                {{ number_format($metrics['total_qty'], 0, ',', '.') }}
                <span style="font-size: 0.85rem; font-weight: 600; color: #64748b;">Unit</span>
            </div>
            <div class="po-metric-footer" style="display: flex; justify-content: space-between; align-items: center; gap: 0.5rem;">
                <span>Sisa Piutang:</span>
                <span style="font-weight: 700; color: {{ $metrics['total_piutang'] > 0 ? '#b45309' : '#047857' }};">
                    Rp {{ number_format($metrics['total_piutang'], 0, ',', '.') }}
                </span>
            </div>
        </div>
    </div>

    {{-- 2 DIAGRAM ANALITIK RINGKAS (TREN OMZET + KOMPOSISI SALURAN) --}}
    <div class="lap-charts-grid">
        <div class="lap-chart-card">
            <div class="lap-chart-header">
                <div>
                    <h2 class="lap-chart-title">Tren Omzet Penjualan</h2>
                    <div class="lap-chart-subtitle">Pergerakan nilai penjualan per periode ({{ $dateInfo['label'] }})</div>
                </div>
                <span class="lap-chart-pill">Skala: {{ $trendChart['granularity'] }}</span>
            </div>
            <div class="lap-chart-canvas-wrap">
                @if (count($trendChart['labels']) > 0)
                    <canvas id="lapTrendChart"></canvas>
                @else
                    <div style="height: 100%; display: flex; align-items: center; justify-content: center; color: #94a3b8; font-size: 0.8125rem;">
                        Belum ada data penjualan pada periode ini.
                    </div>
                @endif
            </div>
        </div>

        <div class="lap-chart-card">
            <div class="lap-chart-header">
                <div>
                    <h2 class="lap-chart-title">Komposisi per Saluran</h2>
                    <div class="lap-chart-subtitle">Proporsi kontribusi 3 jalur penjualan</div>
                </div>
                <span class="lap-chart-pill">3 Saluran</span>
            </div>
            @if ($metrics['total_omzet'] > 0)
                @php
                    $totOmzetNum = (float) ($metrics['total_omzet'] ?? 0);
                    $totOmzetShort = $totOmzetNum >= 1000000000
                        ? 'Rp ' . number_format($totOmzetNum / 1000000000, 2, ',', '.') . ' M'
                        : ($totOmzetNum >= 1000000
                            ? 'Rp ' . number_format($totOmzetNum / 1000000, 2, ',', '.') . ' Jt'
                            : 'Rp ' . number_format($totOmzetNum, 0, ',', '.'));
                @endphp
                <div class="lap-donut-layout">
                    <div class="lap-donut-canvas-box">
                        <canvas id="lapChannelChart"></canvas>
                        <div class="lap-donut-center" aria-hidden="true">
                            <span class="lap-donut-center-label">Total</span>
                            <strong class="lap-donut-center-val">{{ $totOmzetShort }}</strong>
                        </div>
                    </div>
                    <div class="lap-donut-legend">
                        <div class="lap-legend-item">
                            <div class="lap-legend-left">
                                <span class="lap-legend-dot" style="background: #0f172a;"></span>
                                <span class="lap-legend-name">PO Langganan</span>
                            </div>
                            <div class="lap-legend-right">
                                <div class="lap-legend-val">Rp {{ number_format($metrics['po_omzet'], 0, ',', '.') }}</div>
                                <div class="lap-legend-pct">{{ $metrics['po_pct'] }}% ({{ $metrics['po_count'] }})</div>
                            </div>
                        </div>
                        <div class="lap-legend-item">
                            <div class="lap-legend-left">
                                <span class="lap-legend-dot" style="background: #0f766e;"></span>
                                <span class="lap-legend-name">Penjualan Langsung</span>
                            </div>
                            <div class="lap-legend-right">
                                <div class="lap-legend-val">Rp {{ number_format($metrics['direct_omzet'], 0, ',', '.') }}</div>
                                <div class="lap-legend-pct">{{ $metrics['direct_pct'] }}% ({{ $metrics['direct_count'] }})</div>
                            </div>
                        </div>
                        <div class="lap-legend-item">
                            <div class="lap-legend-left">
                                <span class="lap-legend-dot" style="background: #94a3b8;"></span>
                                <span class="lap-legend-name">Bahan Penolong &amp; Bumbu</span>
                            </div>
                            <div class="lap-legend-right">
                                <div class="lap-legend-val">Rp {{ number_format($metrics['bp_omzet'] ?? 0, 0, ',', '.') }}</div>
                                <div class="lap-legend-pct">{{ $metrics['bp_pct'] ?? 0 }}% ({{ $metrics['bp_count'] ?? 0 }})</div>
                            </div>
                        </div>
                    </div>
                </div>
            @else
                <div style="height: 225px; display: flex; align-items: center; justify-content: center; color: #94a3b8; font-size: 0.8125rem;">
                    Belum ada komposisi saluran pada periode ini.
                </div>
            @endif
        </div>
    </div>

    {{-- MAIN UNIFIED CARD: TAB SWITCHER + SMART LIVE SEARCH + FILTER KONTEKSTUAL + TABEL + PAGINATION --}}
    <div class="lap-main-card">
        <div class="lap-control-bar">
            <div class="lap-tabs-row">
                <div class="lap-switcher-pills">
                    <button type="button"
                            onclick="switchLaporanTab('ringkasan')"
                            class="lap-switcher-tab {{ $activeTab === 'ringkasan' ? 'active' : '' }}">
                        <span>Rekap Produk</span>
                        <span class="lap-switcher-badge">{{ number_format($salesByProduct->total(), 0, ',', '.') }}</span>
                    </button>

                    <button type="button"
                            onclick="switchLaporanTab('pelanggan')"
                            class="lap-switcher-tab {{ $activeTab === 'pelanggan' ? 'active' : '' }}">
                        <span>Rekap Pelanggan</span>
                        <span class="lap-switcher-badge">{{ number_format($salesByCustomer->total(), 0, ',', '.') }}</span>
                    </button>

                    <button type="button"
                            onclick="switchLaporanTab('transaksi')"
                            class="lap-switcher-tab {{ $activeTab === 'transaksi' ? 'active' : '' }}">
                        <span>Buku Transaksi</span>
                        <span class="lap-switcher-badge">{{ number_format($transactions->total(), 0, ',', '.') }}</span>
                    </button>
                </div>

                <div class="lap-total-badge">
                    Total: <strong id="lapTotalCountValue">{{ number_format($activeTotalCount, 0, ',', '.') }}</strong> {{ $activeTotalUnit }}
                </div>
            </div>

            <form id="lapFilterForm" method="GET" action="{{ route($baseRoute) }}" class="lap-filter-form">
                <input type="hidden" name="tab" id="lapActiveTabInput" value="{{ $activeTab }}">

                <div class="lap-search-wrapper">
                    <span class="lap-search-icon">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    </span>
                    <input type="text" id="lapSearchInput" name="search" value="{{ $search }}" autocomplete="off"
                           placeholder="{{ $activeTab === 'ringkasan' ? 'Cari kode atau nama produk...' : ($activeTab === 'pelanggan' ? 'Cari kode atau nama pelanggan...' : 'Cari No. SO, No. Faktur, SJ, atau pelanggan...') }}"
                           class="lap-search-input">
                </div>

                @if ($activeTab === 'ringkasan')
                    <select id="filterKategori" name="kategori" class="lap-select-control" aria-label="Kategori Produk">
                        <option value="">Semua Kategori</option>
                        @foreach ($availableCategories as $kat)
                            <option value="{{ $kat }}" {{ $kategori === $kat ? 'selected' : '' }}>{{ $kat }}</option>
                        @endforeach
                    </select>
                @elseif ($activeTab === 'pelanggan')
                    <select id="filterKlasifikasi" name="klasifikasi" class="lap-select-control" aria-label="Klasifikasi Customer">
                        <option value="">Semua Klasifikasi</option>
                        @foreach ($availableClassifications as $klas)
                            <option value="{{ $klas }}" {{ $klasifikasi === $klas ? 'selected' : '' }}>{{ $klas }}</option>
                        @endforeach
                    </select>
                @elseif ($activeTab === 'transaksi')
                    <select id="filterPaymentStatus" name="payment_status" class="lap-select-control" aria-label="Status Pembayaran">
                        <option value="">Semua Status</option>
                        <option value="LUNAS" {{ $paymentStatus === 'LUNAS' ? 'selected' : '' }}>Lunas</option>
                        <option value="PIUTANG" {{ $paymentStatus === 'PIUTANG' ? 'selected' : '' }}>Piutang</option>
                        <option value="TAK_TERTAGIH" {{ $paymentStatus === 'TAK_TERTAGIH' ? 'selected' : '' }}>Tak Tertagih</option>
                        <option value="BELUM_DITAGIH" {{ $paymentStatus === 'BELUM_DITAGIH' ? 'selected' : '' }}>Belum Ditagih</option>
                    </select>
                @endif

                <x-btn-reset id="btnResetLapTableFilter" auto-hide />
            </form>
        </div>

        <div id="lapTableContainer">

            {{-- TAB 1: REKAPITULASI PRODUK TERJUAL --}}
            @if ($activeTab === 'ringkasan')
                <div style="overflow-x: auto;">
                    <table class="laporan-table">
                        <thead>
                            <tr>
                                <th style="width: 44px; text-align: center;">No.</th>
                                <th style="min-width: 120px;">Kode Produk</th>
                                <th style="min-width: 240px;">Nama Produk</th>
                                <th style="min-width: 120px;">Kategori</th>
                                <th style="min-width: 115px; text-align: right;">Qty Terjual</th>
                                <th style="min-width: 125px; text-align: right;">Rata-rata Harga</th>
                                <th style="min-width: 145px; text-align: right;">Total Nilai Omzet</th>
                                <th style="min-width: 120px; text-align: right;">HPP / Unit</th>
                                <th style="min-width: 130px; text-align: right;">Laba Kotor</th>
                                <th style="min-width: 95px; text-align: right;">Margin</th>
                                <th style="min-width: 105px; text-align: right;">Pangsa</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($salesByProduct as $idx => $item)
                                @php
                                    $hasHpp = !empty($item->has_hpp);
                                    $labaKotor = $item->laba_kotor ?? null;
                                    $marginPct = $item->margin_pct ?? null;
                                @endphp
                                <tr>
                                    <td style="text-align: center; color: #94a3b8; font-weight: 600;">{{ $salesByProduct->firstItem() + $idx }}</td>
                                    <td style="font-weight: 600; color: #475569; font-family: monospace; font-size: 0.8rem; white-space: nowrap;">{{ $item->barang_cd }}</td>
                                    <td>
                                        <div style="font-weight: 700; color: #0f172a;">{{ $item->barang_nm }}</div>
                                        <div style="font-size: 0.725rem; color: #64748b;">{{ $item->frekuensi_pesanan }} transaksi</div>
                                    </td>
                                    <td>
                                        <span class="lap-badge lap-badge-slate">{{ $item->jenis_barang_nm }}</span>
                                    </td>
                                    <td style="text-align: right; font-weight: 700; color: #0f172a; font-variant-numeric: tabular-nums;">
                                        {{ number_format((float) $item->total_qty, 0, ',', '.') }}
                                        <span style="font-size: 0.75rem; font-weight: 500; color: #64748b;">{{ $item->satuan_nm }}</span>
                                    </td>
                                    <td style="text-align: right; color: #334155; font-variant-numeric: tabular-nums;">
                                        Rp {{ number_format((float) $item->avg_harga, 0, ',', '.') }}
                                    </td>
                                    <td style="text-align: right; font-weight: 700; color: #0f172a; font-variant-numeric: tabular-nums;">
                                        Rp {{ number_format((float) $item->total_omzet, 0, ',', '.') }}
                                    </td>
                                    <td style="text-align: right; font-variant-numeric: tabular-nums;" @if (!empty($item->batch_tooltip)) title="{{ $item->batch_tooltip }}" @endif>
                                        @if ($hasHpp)
                                            @php
                                                $finBatches = $item->finalized_batches ?? [];
                                                $firstFin = $finBatches[0] ?? null;
                                                $extraFin = max(0, count($finBatches) - 1);
                                            @endphp
                                            <div style="font-weight: 600; color: #334155;">Rp {{ number_format((float) $item->hpp_satuan, 0, ',', '.') }}</div>
                                            <div style="font-size: 0.68rem; color: #64748b; white-space: nowrap;">
                                                {{ $item->hpp_source }}@if ($firstFin) &middot; <span style="font-family: monospace;">{{ $firstFin }}{{ $extraFin > 0 ? ' (+' . $extraFin . ')' : '' }}</span>@endif
                                            </div>
                                        @else
                                            @php
                                                $unfinBatches = $item->unfinalized_batches ?? [];
                                                $firstUnfin = $unfinBatches[0] ?? null;
                                                $extraUnfin = max(0, count($unfinBatches) - 1);
                                            @endphp
                                            <span style="display: inline-block; padding: 2px 7px; border-radius: 9999px; font-size: 0.7rem; font-weight: 600; background: #fffbeb; color: #b45309; border: 1px solid #fde68a; white-space: nowrap;">
                                                {{ $item->hpp_source ?: 'Belum Final' }}
                                            </span>
                                            @if ($firstUnfin)
                                                <div style="font-size: 0.68rem; color: #64748b; font-family: monospace; margin-top: 2px; white-space: nowrap;">
                                                    Batch {{ $firstUnfin }}{{ $extraUnfin > 0 ? ' (+' . $extraUnfin . ')' : '' }}
                                                </div>
                                            @endif
                                        @endif
                                    </td>
                                    <td style="text-align: right; font-weight: 700; font-variant-numeric: tabular-nums; color: {{ !$hasHpp ? '#94a3b8' : (($labaKotor ?? 0) >= 0 ? '#15803d' : '#b91c1c') }};">
                                        @if ($hasHpp && $labaKotor !== null)
                                            Rp {{ number_format((float) $labaKotor, 0, ',', '.') }}
                                        @else
                                            &mdash;
                                        @endif
                                    </td>
                                    <td style="text-align: right; font-variant-numeric: tabular-nums;">
                                        @if ($marginPct !== null)
                                            @if ($marginPct < 0)
                                                <span style="display: inline-block; padding: 2px 7px; border-radius: 5px; font-size: 0.72rem; font-weight: 700; background: #fef2f2; color: #b91c1c; border: 1px solid #fecaca;">{{ number_format((float) $marginPct, 1, ',', '.') }}%</span>
                                                <div style="font-size: 0.675rem; color: #b91c1c; font-weight: 600; margin-top: 2px;">Rugi</div>
                                            @elseif ($marginPct < 15)
                                                <span style="display: inline-block; padding: 2px 7px; border-radius: 5px; font-size: 0.72rem; font-weight: 700; background: #fffbeb; color: #b45309; border: 1px solid #fde68a;">{{ number_format((float) $marginPct, 1, ',', '.') }}%</span>
                                            @else
                                                <span style="display: inline-block; padding: 2px 7px; border-radius: 5px; font-size: 0.72rem; font-weight: 700; background: #f0fdf4; color: #15803d; border: 1px solid #bbf7d0;">{{ number_format((float) $marginPct, 1, ',', '.') }}%</span>
                                            @endif
                                        @else
                                            <span style="color: #94a3b8;">&mdash;</span>
                                        @endif
                                    </td>
                                    <td style="text-align: right; font-weight: 700; color: #475569; font-variant-numeric: tabular-nums;">
                                        {{ $item->kontribusi_pct }}%
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="11" style="text-align: center; padding: 3rem 1rem; color: #94a3b8;">
                                        Tidak ada data produk terjual pada periode &amp; filter ini.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                        @if ($salesByProduct->total() > 0)
                            <tfoot>
                                <tr style="background: #f8fafc; font-weight: 700; border-top: 1.5px solid #e2e8f0;">
                                    <td colspan="4" style="text-align: right; padding: 0.8rem 1rem; color: #475569;">TOTAL KESELURUHAN:</td>
                                    <td style="text-align: right; padding: 0.8rem 1rem; color: #0f172a; font-variant-numeric: tabular-nums;">{{ number_format($productTotals['qty'], 0, ',', '.') }} Unit</td>
                                    <td></td>
                                    <td style="text-align: right; padding: 0.8rem 1rem; color: #0f172a; font-variant-numeric: tabular-nums;">Rp {{ number_format($productTotals['omzet'], 0, ',', '.') }}</td>
                                    <td style="text-align: right; padding: 0.8rem 1rem; color: #334155; font-variant-numeric: tabular-nums;">
                                        @if (!empty($productTotals['has_hpp']))
                                            <div>Rp {{ number_format($productTotals['hpp'], 0, ',', '.') }}</div>
                                            @if (($productTotals['unfinalized_count'] ?? 0) > 0)
                                                <div style="font-size: 0.68rem; font-weight: 500; color: #64748b;">
                                                    Total HPP ({{ $productTotals['finalized_count'] }}/{{ $productTotals['total_products'] }} produk)
                                                </div>
                                            @else
                                                <div style="font-size: 0.68rem; font-weight: 500; color: #64748b;">Total HPP</div>
                                            @endif
                                        @else
                                            <span style="color: #94a3b8; font-weight: 600;">&mdash;</span>
                                        @endif
                                    </td>
                                    <td style="text-align: right; padding: 0.8rem 1rem; font-variant-numeric: tabular-nums; color: {{ empty($productTotals['has_hpp']) ? '#94a3b8' : ($productTotals['laba_kotor'] >= 0 ? '#15803d' : '#b91c1c') }};">
                                        @if (!empty($productTotals['has_hpp']))
                                            <div>Rp {{ number_format($productTotals['laba_kotor'], 0, ',', '.') }}</div>
                                            @if (($productTotals['unfinalized_count'] ?? 0) > 0)
                                                <div style="font-size: 0.68rem; font-weight: 500; color: #64748b;">
                                                    Basis omzet Rp {{ number_format($productTotals['omzet_with_hpp'] ?? 0, 0, ',', '.') }}
                                                </div>
                                            @endif
                                        @else
                                            &mdash;
                                        @endif
                                    </td>
                                    <td style="text-align: right; padding: 0.8rem 1rem; font-variant-numeric: tabular-nums; color: {{ ($productTotals['margin_pct'] ?? null) === null ? '#94a3b8' : ($productTotals['margin_pct'] < 0 ? '#b91c1c' : ($productTotals['margin_pct'] < 15 ? '#b45309' : '#15803d')) }};">
                                        @if ($productTotals['margin_pct'] !== null)
                                            {{ number_format((float) $productTotals['margin_pct'], 1, ',', '.') }}%
                                        @else
                                            &mdash;
                                        @endif
                                    </td>
                                    <td style="text-align: right; padding: 0.8rem 1rem; color: #0f172a;">100.0%</td>
                                </tr>
                            </tfoot>
                        @endif
                    </table>
                </div>

                @include('penjualan.partials.pagination-modern', [
                    'paginator' => $salesByProduct,
                    'unit' => 'produk',
                ])
            @endif

            {{-- TAB 2: REKAPITULASI PELANGGAN --}}
            @if ($activeTab === 'pelanggan')
                <div style="overflow-x: auto;">
                    <table class="laporan-table">
                        <thead>
                            <tr>
                                <th style="width: 44px; text-align: center;">No.</th>
                                <th style="min-width: 120px;">Kode Customer</th>
                                <th style="min-width: 230px;">Nama Pelanggan</th>
                                <th style="min-width: 110px;">Klasifikasi</th>
                                <th style="min-width: 110px; text-align: center;">Transaksi</th>
                                <th style="min-width: 150px; text-align: right;">Total Pembelian</th>
                                <th style="min-width: 145px; text-align: right;">Sisa Piutang</th>
                                <th style="min-width: 105px; text-align: right;">Pangsa</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($salesByCustomer as $idx => $cust)
                                @php
                                    $katBadgeClass = 'lap-badge-slate';
                                @endphp
                                <tr>
                                    <td style="text-align: center; color: #94a3b8; font-weight: 600;">{{ $salesByCustomer->firstItem() + $idx }}</td>
                                    <td style="font-weight: 600; color: #475569; font-family: monospace; font-size: 0.8rem;">{{ $cust->customer_cd }}</td>
                                    <td style="font-weight: 700; color: #0f172a;">{{ $cust->customer_nm }}</td>
                                    <td>
                                        <span class="lap-badge {{ $katBadgeClass }}">{{ $cust->klasifikasi }}</span>
                                    </td>
                                    <td style="text-align: center; font-weight: 600; color: #334155;">
                                        {{ number_format($cust->total_transaksi, 0, ',', '.') }} transaksi
                                    </td>
                                    <td style="text-align: right; font-weight: 700; color: #0f172a; font-variant-numeric: tabular-nums;">
                                        Rp {{ number_format((float) $cust->total_omzet, 0, ',', '.') }}
                                    </td>
                                    <td style="text-align: right; font-weight: 700; font-variant-numeric: tabular-nums; color: {{ (float) $cust->total_sisa_piutang > 0 ? '#b45309' : '#047857' }};">
                                        {{ (float) $cust->total_sisa_piutang > 0 ? 'Rp ' . number_format((float) $cust->total_sisa_piutang, 0, ',', '.') : 'Lunas' }}
                                    </td>
                                    <td style="text-align: right; font-weight: 700; color: #475569; font-variant-numeric: tabular-nums;">
                                        {{ $cust->kontribusi_pct }}%
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" style="text-align: center; padding: 3rem 1rem; color: #94a3b8;">
                                        Tidak ada data transaksi pelanggan pada periode &amp; filter ini.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                        @if ($salesByCustomer->total() > 0)
                            <tfoot>
                                <tr style="background: #f8fafc; font-weight: 700; border-top: 1.5px solid #e2e8f0;">
                                    <td colspan="4" style="text-align: right; padding: 0.8rem 1rem; color: #475569;">TOTAL KESELURUHAN:</td>
                                    <td style="text-align: center; padding: 0.8rem 1rem; color: #0f172a;">{{ number_format($customerTotals['transaksi'], 0, ',', '.') }} transaksi</td>
                                    <td style="text-align: right; padding: 0.8rem 1rem; color: #0f172a; font-variant-numeric: tabular-nums;">Rp {{ number_format($customerTotals['omzet'], 0, ',', '.') }}</td>
                                    <td style="text-align: right; padding: 0.8rem 1rem; color: {{ $customerTotals['piutang'] > 0 ? '#b45309' : '#047857' }}; font-variant-numeric: tabular-nums;">Rp {{ number_format($customerTotals['piutang'], 0, ',', '.') }}</td>
                                    <td style="text-align: right; padding: 0.8rem 1rem; color: #0f172a;">100.0%</td>
                                </tr>
                            </tfoot>
                        @endif
                    </table>
                </div>

                @include('penjualan.partials.pagination-modern', [
                    'paginator' => $salesByCustomer,
                    'unit' => 'pelanggan',
                ])
            @endif

            {{-- TAB 3: BUKU TRANSAKSI GABUNGAN --}}
            @if ($activeTab === 'transaksi')
                <div style="overflow-x: auto;">
                    <table class="laporan-table">
                        <thead>
                            <tr>
                                <th style="width: 44px; text-align: center;">No.</th>
                                <th style="min-width: 150px;">No. Transaksi</th>
                                <th style="min-width: 145px;">Saluran</th>
                                <th style="min-width: 95px;">Tanggal</th>
                                <th style="min-width: 200px;">Pelanggan</th>
                                <th style="min-width: 150px;">Dokumen Terkait</th>
                                <th style="min-width: 130px; text-align: right;">Total Nilai</th>
                                <th style="min-width: 125px; text-align: center;">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($transactions as $idx => $trx)
                                @php
                                    $soNoUpper = strtoupper((string) ($trx->so_no ?? ''));
                                    $custPoUpper = strtoupper((string) ($trx->customer_po_no ?? ''));
                                    $isBp = str_contains($soNoUpper, '/JBP/') || str_starts_with($soNoUpper, 'PBP-') || str_starts_with($custPoUpper, 'PENJUALAN BAHAN PENOLONG');
                                    $isDirect = !$isBp && (str_contains($soNoUpper, '/PJL/') || str_starts_with($soNoUpper, 'DIR-') || str_starts_with($custPoUpper, 'PENJUALAN LANGSUNG'));
                                    $detailUrl = $isBp
                                        ? route('penjualan.bahan-penolong.show', $trx->so_id)
                                        : ($isDirect ? route('penjualan.langsung.show', $trx->so_id) : route('penjualan.so.show', $trx->so_id));
                                    $fakturItem = $trx->faktur;
                                @endphp
                                <tr>
                                    <td style="text-align: center; color: #94a3b8; font-weight: 600;">
                                        {{ $transactions->firstItem() + $idx }}
                                    </td>
                                    <td style="white-space: nowrap;">
                                        <a href="{{ $detailUrl }}" {{ $isExecutive ? 'target="_blank" rel="noopener"' : '' }} style="font-weight: 700; color: #0f172a; font-family: monospace; font-size: 0.825rem; text-decoration: none;" onmouseover="this.style.textDecoration='underline'" onmouseout="this.style.textDecoration='none'">
                                            {{ $trx->so_no }}
                                        </a>
                                    </td>
                                    <td>
                                        @if ($isBp)
                                            <span class="lap-badge lap-badge-ch-bp">Bahan Penolong</span>
                                        @elseif ($isDirect)
                                            <span class="lap-badge lap-badge-ch-direct">Penjualan Langsung</span>
                                        @else
                                            <span class="lap-badge lap-badge-ch-po">PO Langganan</span>
                                        @endif
                                    </td>
                                    <td style="color: #334155; font-weight: 600; font-variant-numeric: tabular-nums; white-space: nowrap;">
                                        {{ \Carbon\Carbon::parse($trx->so_tgl)->format('d/m/Y') }}
                                    </td>
                                    <td>
                                        <div style="font-weight: 700; color: #0f172a;">{{ $trx->customer?->customer_nm ?? 'Pelanggan Umum' }}</div>
                                        @if ($trx->customer?->customer_cd)
                                            <div style="font-size: 0.725rem; color: #64748b;">{{ $trx->customer->customer_cd }}</div>
                                        @endif
                                    </td>
                                    <td style="font-size: 0.75rem; color: #475569;">
                                        @if (!$isBp && !$isDirect && $fakturItem)
                                            <div><span style="color:#64748b;">Faktur:</span> <strong>{{ $fakturItem->faktur_no }}</strong></div>
                                        @elseif (!$isBp && !$isDirect && $trx->faktur_no)
                                            <div><span style="color:#64748b;">Faktur:</span> <strong>{{ $trx->faktur_no }}</strong></div>
                                        @endif
                                        @if (!$isBp && !$isDirect && $trx->surat_jalan_no)
                                            <div><span style="color:#64748b;">SJ:</span> {{ $trx->surat_jalan_no }}</div>
                                        @endif
                                        @if ($isBp || $isDirect)
                                            <span style="color: #64748b;">Nota Kontan</span>
                                        @elseif (!$fakturItem && !$trx->faktur_no && !$trx->surat_jalan_no)
                                            <span style="color: #94a3b8;">-</span>
                                        @endif
                                    </td>
                                    <td style="text-align: right; font-weight: 700; color: #0f172a; font-variant-numeric: tabular-nums; white-space: nowrap;">
                                        Rp {{ number_format((float) $trx->total_tagihan, 0, ',', '.') }}
                                    </td>
                                    <td style="text-align: center;">
                                        @if ($isDirect || $isBp || ($fakturItem && $fakturItem->status_pembayaran === 'LUNAS'))
                                            <span class="lap-badge lap-badge-emerald">Lunas</span>
                                        @elseif ($fakturItem && $fakturItem->status_pembayaran === 'TAK_TERTAGIH')
                                            <span class="lap-badge lap-badge-danger">Tak Tertagih</span>
                                        @elseif ($fakturItem && (float) $fakturItem->sisa_piutang > 0)
                                            <span class="lap-badge lap-badge-amber">Piutang</span>
                                        @else
                                            <span class="lap-badge lap-badge-slate">Belum Ditagih</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" style="text-align: center; padding: 3rem 1rem; color: #94a3b8;">
                                        Tidak ada transaksi yang sesuai dengan kriteria filter.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @include('penjualan.partials.pagination-modern', [
                    'paginator' => $transactions,
                    'unit' => 'transaksi',
                ])
            @endif

        </div>
    </div>

</div>

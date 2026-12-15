@extends('layouts.app')

@section('title', 'Buku Rekapitulasi Stok Harian & Nilai Persediaan - ERP PT Mirasa')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/gudang/stok/stok-rekap.css') }}?v={{ file_exists(public_path('css/gudang/stok/stok-rekap.css')) ? filemtime(public_path('css/gudang/stok/stok-rekap.css')) : time() }}">
@endpush

@section('content')
<div class="rekap-page-wrapper">

    {{-- 1. TOP HEADER SECTION --}}
    <div class="rekap-top-header">
        <div>
            <div class="rekap-header-kicker">Gudang &amp; Logistik / Rekapitulasi Stok</div>
            <h1 class="rekap-header-title">Buku Rekapitulasi Stok Harian &amp; Nilai Persediaan</h1>
            <p class="rekap-header-subtitle">
                Monitoring saldo awal, mutasi masuk/keluar, saldo penutupan harian, dan estimasi nilai persediaan barang.
            </p>
        </div>

        <div class="rekap-header-actions">
            <a href="{{ route('gudang.stok.rekap.export-excel', request()->all()) }}"
               class="btn-pill-outline"
               title="Download Rekap Stok format Excel (.xlsx)">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
                <span>Export Excel</span>
            </a>

            <a href="{{ route('gudang.stok.rekap.export-pdf', request()->all()) }}"
               target="_blank"
               class="btn-pill-outline"
               title="Buka &amp; Cetak Laporan Rekapitulasi Dokumen PDF Resmi">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                </svg>
                <span>Export PDF</span>
            </a>

            <a href="{{ route('gudang.stok.index') }}"
               class="btn-pill-dark"
               title="Kembali ke halaman Lacak Stok &amp; pemantauan batch FIFO">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                </svg>
                <span>Kembali ke Lacak Stok</span>
            </a>
        </div>
    </div>

    {{-- 2. KPI SUMMARY CARDS (4 KARTU SERAGAM MONOKROMATIK) --}}
    <div class="rekap-metrics-grid">
        {{-- Card 1: Total Nilai Persediaan --}}
        <div class="rekap-metric-card">
            <div class="rekap-metric-top">
                <span class="rekap-metric-label">Total Nilai {{ $tab === 'hasil_produksi' ? 'Gudang Jadi' : 'Bahan Baku & Penolong' }}</span>
                <span class="rekap-metric-icon">
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/>
                    </svg>
                </span>
            </div>
            <div class="rekap-metric-value">
                Rp {{ number_format($totals['grand_nilai_persediaan'], 0, ',', '.') }}
            </div>
            <div class="rekap-metric-footer">
                Estimasi nilai stok {{ $tab === 'hasil_produksi' ? 'barang jadi' : 'bahan baku & penolong' }} per {{ $tanggal }}
            </div>
        </div>

        {{-- Card 2: Saldo Fisik Komoditas Utama --}}
        <div class="rekap-metric-card">
            <div class="rekap-metric-top">
                <span class="rekap-metric-label">
                    {{ $tab === 'hasil_produksi' ? 'Total Stok Gudang Jadi' : 'Total Bahan Utama' }}
                </span>
                <span class="rekap-metric-icon">
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                    </svg>
                </span>
            </div>
            <div class="rekap-metric-value">
                @if($tab === 'hasil_produksi')
                    {{ number_format($totals['total_karton_fg'], 0, ',', '.') }} <span class="rekap-metric-unit">Karton FG</span>
                @else
                    {{ number_format($totals['total_singkong_kg'], 0, ',', '.') }} <span class="rekap-metric-unit">Kg Singkong</span>
                @endif
            </div>
            <div class="rekap-metric-footer">
                @if($tab === 'hasil_produksi')
                    + {{ number_format($totals['total_berko_kg'], 1, ',', '.') }} Kg Berko (WIP)
                @else
                    + {{ number_format($totals['total_minyak_kg'], 1, ',', '.') }} Kg Minyak / CNG
                @endif
            </div>
        </div>

        {{-- Card 3: Pergerakan Mutasi Hari Ini --}}
        <div class="rekap-metric-card">
            <div class="rekap-metric-top">
                <span class="rekap-metric-label">Mutasi Hari Ini (IN / OUT)</span>
                <span class="rekap-metric-icon">
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M7 16V4m0 0L3 8m4-4l4 4m6 0v12m0 0l4-4m-4 4l-4-4"/>
                    </svg>
                </span>
            </div>
            <div class="rekap-metric-value">
                <span class="rekap-val-in">+{{ number_format($totals['grand_masuk'], 1, ',', '.') }}</span>
                <span class="rekap-metric-sep">/</span>
                <span class="rekap-val-out">-{{ number_format($totals['grand_keluar'], 1, ',', '.') }}</span>
            </div>
            <div class="rekap-metric-footer">
                <strong>{{ $totals['sku_bergerak_count'] }}</strong> komoditas bergerak pada {{ $tanggal }}
            </div>
        </div>

        {{-- Card 4: Status Ambang Batas SKU --}}
        <div class="rekap-metric-card">
            <div class="rekap-metric-top">
                <span class="rekap-metric-label-wrap">
                    @if($totals['sku_habis'] > 0)
                        <span class="rekap-dot-indicator rekap-dot-danger" aria-hidden="true"></span>
                    @elseif($totals['sku_rendah'] > 0)
                        <span class="rekap-dot-indicator rekap-dot-warning" aria-hidden="true"></span>
                    @endif
                    <span class="rekap-metric-label">Status Ambang Batas SKU</span>
                </span>
                <span class="rekap-metric-icon">
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                </span>
            </div>
            <div class="rekap-metric-value rekap-metric-split">
                <span>{{ $totals['sku_aman'] }} <span class="rekap-metric-unit">Aman</span></span>
                <span class="rekap-metric-sep">&middot;</span>
                <span class="{{ $totals['sku_rendah'] > 0 ? 'rekap-val-warn' : 'rekap-val-muted' }}">
                    {{ $totals['sku_rendah'] }} <span class="rekap-metric-unit">Rendah</span>
                </span>
                <span class="rekap-metric-sep">&middot;</span>
                <span class="{{ $totals['sku_habis'] > 0 ? 'rekap-val-out' : 'rekap-val-muted' }}">
                    {{ $totals['sku_habis'] }} <span class="rekap-metric-unit">Habis</span>
                </span>
            </div>
            <div class="rekap-metric-footer">
                Monitoring dari total <strong>{{ $totals['total_sku'] }} SKU</strong> terdaftar
            </div>
        </div>
    </div>

    {{-- 3. MAIN CARD (TAB SWITCHER + FILTER BAR + TABLE + FOOTER) --}}
    <div class="rekap-main-card">

        {{-- Topbar: Tab Switcher Pill & Quick Snapshot Date Navigation --}}
        <div class="rekap-card-topbar">
            <div class="rekap-tab-group">
                <div class="po-status-pills" role="tablist" aria-label="Kategori Rekap Stok">
                    <a href="{{ route('gudang.stok.rekap', array_merge(request()->except(['tab', 'page', 'jenis_cd', 'status']), ['tab' => 'bahan', 'jenis_cd' => 'all'])) }}"
                       class="po-status-tab {{ $tab === 'bahan' ? 'active' : '' }}"
                       role="tab"
                       aria-selected="{{ $tab === 'bahan' ? 'true' : 'false' }}">
                        <span>Bahan Baku &amp; Penolong</span>
                        <span class="badge-count">BB &middot; BP</span>
                    </a>
                    <a href="{{ route('gudang.stok.rekap', array_merge(request()->except(['tab', 'page', 'jenis_cd', 'status']), ['tab' => 'hasil_produksi', 'jenis_cd' => 'all'])) }}"
                       class="po-status-tab {{ $tab === 'hasil_produksi' ? 'active' : '' }}"
                       role="tab"
                       aria-selected="{{ $tab === 'hasil_produksi' ? 'true' : 'false' }}">
                        <span>Hasil Produksi</span>
                        <span class="badge-count">FG &middot; WIP</span>
                    </a>
                </div>
            </div>

            <div class="rekap-date-nav-group">
                <span class="rekap-date-display">
                    <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                    </svg>
                    <span>{{ $formattedDateIndo }}</span>
                </span>
                <a href="{{ route('gudang.stok.rekap', array_merge(request()->except('page'), ['tanggal' => $prevDate])) }}"
                   class="btn-pill-outline btn-pill-xs"
                   title="Mundur satu hari ({{ $prevDate }})">
                    &laquo; Kemarin
                </a>
                <a href="{{ route('gudang.stok.rekap', array_merge(request()->except('page'), ['tanggal' => $nextDate])) }}"
                   class="btn-pill-outline btn-pill-xs"
                   title="Maju satu hari ({{ $nextDate }})">
                    Besok &raquo;
                </a>
                @if(!$isToday)
                    <a href="{{ route('gudang.stok.rekap', array_merge(request()->except('page'), ['tanggal' => date('Y-m-d')])) }}"
                       class="btn-pill-dark btn-pill-xs"
                       title="Kembali ke posisi hari ini">
                        Hari Ini
                    </a>
                @endif
            </div>
        </div>

        {{-- Filter Bar --}}
        <div class="rekap-filter-bar">
            <form action="{{ route('gudang.stok.rekap') }}" method="GET" class="rekap-filter-form" id="tableFilterForm">
                <input type="hidden" name="tab" value="{{ $tab }}">

                <div class="rekap-filter-field">
                    <label for="rekapDatePicker" class="rekap-filter-label">Tanggal Snapshot</label>
                    <input type="date"
                           id="rekapDatePicker"
                           name="tanggal"
                           value="{{ $tanggal }}"
                           class="rekap-filter-control"
                           title="Pilih tanggal snapshot persediaan">
                </div>

                <div class="rekap-filter-field">
                    <label for="rekapGudangSelect" class="rekap-filter-label">Lokasi Gudang</label>
                    <select id="rekapGudangSelect" name="gudang_id" class="rekap-filter-control">
                        <option value="">Semua Lokasi Gudang</option>
                        @foreach($gudangList as $g)
                            <option value="{{ $g->gudang_id }}" {{ (string)request('gudang_id') === (string)$g->gudang_id ? 'selected' : '' }}>
                                {{ $g->display_name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="rekap-filter-field">
                    <label for="rekapJenisSelect" class="rekap-filter-label">Kategori</label>
                    <select id="rekapJenisSelect" name="jenis_cd" class="rekap-filter-control">
                        @if($tab === 'hasil_produksi')
                            <option value="all" {{ request('jenis_cd', 'all') === 'all' ? 'selected' : '' }}>Semua Hasil Produksi</option>
                            <option value="FG" {{ request('jenis_cd') === 'FG' ? 'selected' : '' }}>Barang Jadi (FG)</option>
                            <option value="WIP" {{ request('jenis_cd') === 'WIP' ? 'selected' : '' }}>Setengah Jadi / Berko (WIP)</option>
                        @else
                            <option value="all" {{ request('jenis_cd', 'all') === 'all' ? 'selected' : '' }}>Semua Bahan</option>
                            <option value="BB" {{ in_array(request('jenis_cd'), ['BB', 'RAW']) ? 'selected' : '' }}>Bahan Baku (BB)</option>
                            <option value="BP" {{ request('jenis_cd') === 'BP' ? 'selected' : '' }}>Penolong (BP)</option>
                            <option value="PACK" {{ request('jenis_cd') === 'PACK' ? 'selected' : '' }}>Kemasan (PACK)</option>
                            <option value="SUPP" {{ request('jenis_cd') === 'SUPP' ? 'selected' : '' }}>Bumbu (SUPP)</option>
                        @endif
                    </select>
                </div>

                <div class="rekap-filter-field">
                    <label for="rekapStatusSelect" class="rekap-filter-label">Status Stok</label>
                    <select id="rekapStatusSelect" name="status" class="rekap-filter-control">
                        <option value="all" {{ request('status', 'all') === 'all' ? 'selected' : '' }}>Semua Status</option>
                        <option value="habis" {{ request('status') === 'habis' ? 'selected' : '' }}>Habis ({{ $totals['sku_habis'] }})</option>
                        <option value="rendah" {{ in_array(request('status'), ['rendah', 'sedang']) ? 'selected' : '' }}>Rendah ({{ $totals['sku_rendah'] }})</option>
                        <option value="bergerak" {{ request('status') === 'bergerak' ? 'selected' : '' }}>Mutasi Hari Ini</option>
                    </select>
                </div>

                <div class="rekap-filter-field">
                    <label for="rekapSearchInput" class="rekap-filter-label">Pencarian</label>
                    <input type="text"
                           id="rekapSearchInput"
                           name="search"
                           class="rekap-filter-control"
                           placeholder="Cari kode atau nama barang..."
                           value="{{ request('search') }}">
                </div>

                <div class="rekap-filter-actions">
                    <button type="submit" class="btn-pill-dark btn-pill-sm">Terapkan</button>
                    @if(request('search') || request('gudang_id') || request('jenis_cd', 'all') !== 'all' || request('status', 'all') !== 'all')
                        <a href="{{ route('gudang.stok.rekap', ['tab' => $tab, 'tanggal' => $tanggal]) }}"
                           class="btn-pill-outline btn-pill-sm"
                           title="Reset filter pencarian">
                            Reset
                        </a>
                    @endif
                </div>
            </form>
        </div>

        {{-- Table Section Header --}}
        <div class="rekap-table-header">
            <h3 class="rekap-table-title">
                Daftar Saldo &amp; Nilai {{ $tab === 'hasil_produksi' ? 'Hasil Produksi' : 'Bahan Baku & Penolong' }}
            </h3>
            <span class="rekap-total-text">
                Total: <strong>{{ $rekapList->total() }}</strong> item
            </span>
        </div>

        {{-- Tabel Rekapitulasi Saldo & Nilai --}}
        <div class="rekap-table-wrap">
            <table class="rekap-data-table">
                <thead>
                    <tr>
                        <th class="rekap-col-no">No</th>
                        <th>Kode</th>
                        <th>Nama Barang</th>
                        <th class="rekap-col-right">Stok Awal</th>
                        <th class="rekap-col-right">Masuk (IN)</th>
                        <th class="rekap-col-right">Keluar (OUT)</th>
                        <th>Keterangan</th>
                        <th class="rekap-col-right">Stok Akhir</th>
                        <th class="rekap-col-center">Satuan</th>
                        <th class="rekap-col-right">Harga Pokok</th>
                        <th class="rekap-col-right">Total Nilai</th>
                        <th class="rekap-col-center">Status</th>
                        <th class="rekap-col-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($rekapList as $idx => $item)
                        @php
                            $awal = (float) $item->stok_awal;
                            $masuk = (float) $item->total_masuk;
                            $keluar = (float) $item->total_keluar;
                            $akhir = (float) $item->stok_akhir;
                            $minQty = (float) $item->batas_minimum_qty;
                            $harga = (float) $item->harga_satuan;
                            $nilai = (float) $item->nilai_persediaan;
                            $satuan = $item->satuanDasar?->satuan_cd ?? 'KG';
                            $jenisCd = $item->jenisBarang?->jenis_barang_cd ?? 'RAW';
                            $menuId = 'menu-rekap-' . $item->barang_id;
                            $isMoved = ($masuk > 0 || $keluar > 0);

                            $fmtAwal = (floor($awal) == $awal) ? number_format($awal, 0, ',', '.') : number_format($awal, 2, ',', '.');
                            $fmtMasuk = (floor($masuk) == $masuk) ? number_format($masuk, 0, ',', '.') : number_format($masuk, 2, ',', '.');
                            $fmtKeluar = (floor($keluar) == $keluar) ? number_format($keluar, 0, ',', '.') : number_format($keluar, 2, ',', '.');
                            $fmtAkhir = (floor($akhir) == $akhir) ? number_format($akhir, 0, ',', '.') : number_format($akhir, 2, ',', '.');

                            $badgeClass = match($jenisCd) {
                                'FG' => 'rekap-badge-fg',
                                'WIP' => 'rekap-badge-wip',
                                'RAW', 'BB' => 'rekap-badge-bb',
                                'BP' => 'rekap-badge-bp',
                                'PACK' => 'rekap-badge-pack',
                                'SUPP' => 'rekap-badge-supp',
                                default => 'rekap-badge-bb',
                            };
                            $badgeLabel = ($jenisCd === 'RAW' || $jenisCd === 'BB') ? 'BB' : $jenisCd;
                        @endphp
                        <tr class="{{ $isMoved ? 'row-moved-today' : '' }}">
                            <td class="rekap-col-no">
                                {{ $rekapList->firstItem() + $idx }}
                            </td>
                            <td>
                                <span class="rekap-code-pill">{{ $item->barang_cd }}</span>
                            </td>
                            <td>
                                <div class="rekap-item-cell">
                                    <span class="rekap-pill-badge {{ $badgeClass }}">
                                        <span class="dot" aria-hidden="true"></span>
                                        <span>{{ $badgeLabel }}</span>
                                    </span>
                                    <span class="rekap-item-name">{{ $item->barang_nm }}</span>
                                </div>
                            </td>
                            <td class="rekap-col-right rekap-qty-muted">
                                {{ $fmtAwal }}
                            </td>
                            <td class="rekap-col-right {{ $masuk > 0 ? 'rekap-qty-in' : 'rekap-qty-dash' }}">
                                @if($masuk > 0)
                                    +{{ $fmtMasuk }}
                                @else
                                    -
                                @endif
                            </td>
                            <td class="rekap-col-right {{ $keluar > 0 ? 'rekap-qty-out' : 'rekap-qty-dash' }}">
                                @if($keluar > 0)
                                    -{{ $fmtKeluar }}
                                @else
                                    -
                                @endif
                            </td>
                            <td>
                                @if(!empty($item->keterangan_txt))
                                    <span class="rekap-ket-text" title="{{ $item->keterangan_txt }}">
                                        {{ \Illuminate\Support\Str::limit($item->keterangan_txt, 32) }}
                                    </span>
                                @else
                                    <span class="rekap-qty-dash">-</span>
                                @endif
                            </td>
                            <td class="rekap-col-right">
                                <span class="rekap-saldo-akhir {{ $akhir <= 0 ? 'is-habis' : ($akhir <= $minQty ? 'is-rendah' : '') }}">
                                    {{ $fmtAkhir }}
                                </span>
                            </td>
                            <td class="rekap-col-center rekap-satuan-cell">
                                {{ $satuan }}
                            </td>
                            <td class="rekap-col-right rekap-money-muted">
                                Rp {{ number_format($harga, 0, ',', '.') }}
                            </td>
                            <td class="rekap-col-right rekap-money-strong">
                                Rp {{ number_format($nilai, 0, ',', '.') }}
                            </td>
                            <td class="rekap-col-center">
                                @if($akhir <= 0)
                                    <span class="rekap-pill-badge rekap-badge-habis">
                                        <span class="dot" aria-hidden="true"></span>
                                        <span>HABIS</span>
                                    </span>
                                @elseif($akhir <= $minQty)
                                    <span class="rekap-pill-badge rekap-badge-rendah">
                                        <span class="dot" aria-hidden="true"></span>
                                        <span>RENDAH</span>
                                    </span>
                                @else
                                    <span class="rekap-pill-badge rekap-badge-aman">
                                        <span class="dot" aria-hidden="true"></span>
                                        <span>AMAN</span>
                                    </span>
                                @endif
                            </td>
                            <td class="rekap-col-center">
                                <button type="button"
                                        class="btn-action-trigger"
                                        onclick="toggleSmartActionDropdown(this, event, '{{ $menuId }}')">
                                    <span>Aksi</span>
                                    <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                                    </svg>
                                </button>
                                <div id="{{ $menuId }}" class="action-dropdown-menu">
                                    <a href="{{ route('gudang.stok.ledger', ['barang_id' => $item->barang_id, 'gudang_id' => $gudangId]) }}" class="action-dropdown-item">
                                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                        </svg>
                                        <span>Kartu Stok Ledger</span>
                                    </a>
                                    <a href="{{ route('gudang.stok.index', ['search' => $item->barang_cd, 'view' => 'batch']) }}" class="action-dropdown-item">
                                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                                        </svg>
                                        <span>Rincian Batch FIFO</span>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="13" class="rekap-empty-cell">
                                <div class="rekap-empty-title">Tidak Ada Data Rekap Stok</div>
                                <div class="rekap-empty-desc">Tidak ditemukan komoditas pada tanggal {{ $tanggal }} untuk kriteria yang dipilih.</div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                @if($rekapList->count() > 0)
                    <tfoot>
                        <tr>
                            <td colspan="4" class="rekap-col-right">Total Keseluruhan ({{ $totals['total_sku'] }} SKU):</td>
                            <td class="rekap-col-right rekap-qty-in">+{{ number_format($totals['grand_masuk'], 1, ',', '.') }}</td>
                            <td class="rekap-col-right rekap-qty-out">-{{ number_format($totals['grand_keluar'], 1, ',', '.') }}</td>
                            <td colspan="4"></td>
                            <td class="rekap-col-right rekap-money-strong">Rp {{ number_format($totals['grand_nilai_persediaan'], 0, ',', '.') }}</td>
                            <td colspan="2"></td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>

        {{-- Footer Paginasi --}}
        @if($rekapList->hasPages())
            <div class="rekap-pagination-footer">
                <div class="rekap-pagination-info">
                    Menampilkan <strong>{{ $rekapList->firstItem() }}</strong> - <strong>{{ $rekapList->lastItem() }}</strong> dari <strong>{{ $rekapList->total() }}</strong> komoditas
                </div>
                <div>
                    {{ $rekapList->links() }}
                </div>
            </div>
        @endif
    </div>
</div>
@endsection

@push('scripts')
    <script src="{{ asset('js/gudang/stok/stok-rekap.js') }}?v={{ file_exists(public_path('js/gudang/stok/stok-rekap.js')) ? filemtime(public_path('js/gudang/stok/stok-rekap.js')) : time() }}"></script>
@endpush

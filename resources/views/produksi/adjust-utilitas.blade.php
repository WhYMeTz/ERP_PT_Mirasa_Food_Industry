@extends('layouts.app')

@section('title', 'Penyesuaian Biaya Utilitas Bulanan - PT Mirasa Food Industry')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/produksi/produksi-adjust-utilitas.css') }}?v={{ filemtime(public_path('css/produksi/produksi-adjust-utilitas.css')) }}">
@endpush

@section('content')
@php
    $modalCount = (int) (($report ?? [])['count'] ?? 0);
    $modalTot = (($report ?? [])['totals'] ?? [
        'total_wip_qty' => 0,
        'cng_mmbtu' => 0,
        'listrik_air_telp_nilai' => 0,
        'cng_nilai' => 0,
    ]);

    $prodDays = collect($report['days'] ?? [])->filter(fn($d) => !empty($d['has_data']));
    $tarifListrikDefault = (float) ($fohRates['listrik'] ?? 223.80);
    $tarifCngDefault = (float) ($tarifCngDefault ?? 263001.00);
@endphp

<div class="adj-container">
    {{-- 1. BREADCRUMB --}}
    <nav class="adj-breadcrumb" aria-label="Breadcrumb">
        <a href="{{ route('produksi.cng-monitoring', ['tahun' => $year, 'bulan' => $month]) }}">Monitoring Gas CNG</a>
        <span class="adj-breadcrumb-sep">/</span>
        <span class="adj-breadcrumb-current">Penyesuaian Utilitas Bulanan</span>
    </nav>

    {{-- 2. HEADER BAR --}}
    <div class="adj-header-bar">
        <div class="adj-header-info">
            <div class="adj-header-title">
                <a href="{{ route('produksi.cng-monitoring', ['tahun' => $year, 'bulan' => $month]) }}"
                   class="adj-back-link"
                   aria-label="Kembali ke Monitoring Gas CNG"
                   title="Kembali ke Monitoring Gas CNG">
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                    </svg>
                </a>
                <h1>Penyesuaian Biaya Utilitas Bulanan</h1>
                <span class="adj-pill-badge adj-pill-code">{{ $monthsList[$month] ?? $month }} {{ $year }}</span>
                <span class="adj-pill-badge">{{ $prodDays->count() }} Hari Kerja</span>
            </div>
            <p class="adj-header-desc">
                Alokasi penyesuaian tagihan faktur Gas Alam CNG aktual bulanan ke seluruh lembar produksi harian secara proporsional.
            </p>
        </div>

        <div class="adj-header-actions">
            <form action="{{ route('produksi.adjust-utilitas') }}" method="GET" class="adj-filter-form">
                <select name="bulan" class="adj-filter-select" onchange="this.form.submit()" aria-label="Pilih Bulan">
                    @foreach ($monthsList as $num => $nm)
                        <option value="{{ $num }}" {{ $num == $month ? 'selected' : '' }}>{{ $nm }}</option>
                    @endforeach
                </select>
                <select name="tahun" class="adj-filter-select" onchange="this.form.submit()" aria-label="Pilih Tahun">
                    @for ($y = date('Y'); $y >= 2024; $y--)
                        <option value="{{ $y }}" {{ $y == $year ? 'selected' : '' }}>{{ $y }}</option>
                    @endfor
                </select>
            </form>

            <a href="{{ route('produksi.cng-monitoring', ['tahun' => $year, 'bulan' => $month]) }}" class="btn-header-secondary">
                <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                </svg>
                <span>Monitoring Gas CNG</span>
            </a>
        </div>
    </div>

    {{-- 3. SEGMENTED TAB SWITCHER --}}
    <div class="adj-tab-switcher" role="tablist">
        <a href="{{ route('produksi.adjust-utilitas', ['tahun' => $year, 'bulan' => $month]) }}" class="adj-tab-item active">
            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
            </svg>
            <span>1. Rekonsiliasi Tagihan Bulanan (Faktur Total)</span>
        </a>
        <a href="{{ route('produksi.adjust-cng-harian', ['tahun' => $year, 'bulan' => $month]) }}" class="adj-tab-item">
            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 18.657A8 8 0 016.343 7.343S7 9 9 10c0-2 .5-5 2.986-7C14 5 16.09 5.777 17.656 7.343A7.975 7.975 0 0120 13a7.975 7.975 0 01-2.343 5.657z"/>
            </svg>
            <span>2. Penyesuaian Gas Harian &amp; Balancing</span>
        </a>
    </div>

    {{-- 4. NOTIFIKASI SUKSES & ERROR --}}
    @if(session('success'))
        <div class="adj-flash-banner adj-flash-success" role="status">
            <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if(session('error'))
        <div class="adj-flash-banner adj-flash-error" role="alert">
            <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    {{-- 5. KPI SUMMARY CARDS --}}
    <div class="adj-kpi-grid">
        <div class="adj-kpi-card">
            <div class="adj-kpi-header">
                <div>
                    <span class="adj-kpi-label">Hari Kerja Produksi</span>
                    <div class="adj-kpi-value">{{ $prodDays->count() }} Hari</div>
                </div>
                <div class="adj-kpi-icon">
                    <svg width="17" height="17" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                    </svg>
                </div>
            </div>
            <div class="adj-kpi-subtext">{{ $modalCount }} Dokumen Produksi ({{ $monthsList[$month] ?? $month }} {{ $year }})</div>
        </div>

        <div class="adj-kpi-card">
            <div class="adj-kpi-header">
                <div>
                    <span class="adj-kpi-label">Total Pemakaian Gas CNG</span>
                    <div class="adj-kpi-value is-mono">{{ number_format($modalTot['cng_mmbtu'], 2, ',', '.') }} MMBTU</div>
                </div>
                <div class="adj-kpi-icon">
                    <svg width="17" height="17" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 18.657A8 8 0 016.343 7.343S7 9 9 10c0-2 .5-5 2.986-7C14 5 16.09 5.777 17.656 7.343A7.975 7.975 0 0120 13a7.975 7.975 0 01-2.343 5.657z"/>
                    </svg>
                </div>
            </div>
            <div class="adj-kpi-subtext">Energi Boiler &amp; Penggorengan Keripik</div>
        </div>

        <div class="adj-kpi-card">
            <div class="adj-kpi-header">
                <div>
                    <span class="adj-kpi-label">Total Output WIP</span>
                    <div class="adj-kpi-value is-mono">{{ number_format($modalTot['total_wip_qty'], 2, ',', '.') }} kg</div>
                </div>
                <div class="adj-kpi-icon">
                    <svg width="17" height="17" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                    </svg>
                </div>
            </div>
            <div class="adj-kpi-subtext">Total hasil olahan curah</div>
        </div>

        <div class="adj-kpi-card">
            <div class="adj-kpi-header">
                <div>
                    <span class="adj-kpi-label">Total Beban Gas Terkini</span>
                    <div class="adj-kpi-value is-mono">Rp {{ number_format($modalTot['cng_nilai'], 0, ',', '.') }}</div>
                </div>
                <div class="adj-kpi-icon">
                    <svg width="17" height="17" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
            </div>
            <div class="adj-kpi-subtext">Beban tercatat bulan {{ $monthsList[$month] ?? $month }}</div>
        </div>
    </div>

    {{-- 6. KONTEN UTAMA PENYESUAIAN UTILITAS --}}
    @if($modalCount == 0)
        <div class="adj-empty-card">
            <svg width="40" height="40" fill="none" stroke="#cbd5e1" viewBox="0 0 24 24" style="margin: 0 auto 0.75rem auto;" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
            </svg>
            <div style="font-weight: 700; font-size: 1rem; color: #0f172a; margin-bottom: 0.25rem;">
                Tidak Ada Catatan Produksi
            </div>
            <p style="font-size: 0.825rem; margin: 0;">
                Belum terdapat lembar catatan produksi pada periode <strong>{{ $monthsList[$month] ?? $month }} {{ $year }}</strong>. Silakan pilih periode bulan lain pada filter di atas.
            </p>
        </div>
    @else
        <form id="formMainAdjustUtilitas" action="{{ route('produksi.adjust-utilitas.store') }}" method="POST">
            @csrf
            <input type="hidden" name="tahun" value="{{ $year }}">
            <input type="hidden" name="bulan" value="{{ $month }}">
            <input type="hidden" name="redirect_to" value="adjust">
            <input type="hidden" name="adjust_cng" value="1">
            <input type="hidden" name="mode_cng" value="total_tagihan">
            <input type="hidden" name="adjust_listrik" value="0">

            {{-- KARTU 1: PENYESUAIAN TOTAL FAKTUR GAS BULANAN --}}
            <div class="adj-card">
                <div class="adj-card-header">
                    <div class="adj-card-header-left">
                        <div class="adj-card-icon">
                            <svg width="17" height="17" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 18.657A8 8 0 016.343 7.343S7 9 9 10c0-2 .5-5 2.986-7C14 5 16.09 5.777 17.656 7.343A7.975 7.975 0 0120 13a7.975 7.975 0 01-2.343 5.657z"/>
                            </svg>
                        </div>
                        <div>
                            <h2 class="adj-card-title">Penyesuaian Total Tagihan Faktur Gas Alam CNG (Boiler &amp; Fryer)</h2>
                            <span class="adj-card-subtitle">
                                Masukkan total tagihan faktur aktual bulanan dari vendor. Biaya didistribusikan proporsional sesuai pemakaian fisik MMBTU tiap hari.
                            </span>
                        </div>
                    </div>
                    <span class="adj-card-badge">Alokasi Faktur Bulanan</span>
                </div>

                <div class="adj-card-body">
                    {{-- BAGIAN 1: PARAMETER ACUAN KONTRAK VENDOR & KURS JISDOR --}}
                    <div class="adj-section-box">
                        <div class="adj-section-header">
                            <div class="adj-section-title-wrap">
                                <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                                </svg>
                                <span class="adj-section-title">1. Acuan Kontrak Vendor &amp; Kurs JISDOR BI</span>
                            </div>
                            <span class="adj-section-hint">Nilai USD dan Kurs dapat disesuaikan</span>
                        </div>

                        <div class="adj-grid-3">
                            <div>
                                <label for="input_cng_tarif_usd" class="adj-field-label">
                                    Tarif Kontrak Vendor (USD / MMBTU)
                                </label>
                                <div class="input-addon-group">
                                    <span class="addon-prefix">$</span>
                                    <input type="number" step="0.01" min="0"
                                           name="cng_tarif_usd"
                                           id="input_cng_tarif_usd"
                                           class="form-control addon-input-field"
                                           value="{{ old('cng_tarif_usd', $energiRates['cng_tarif_usd'] ?? 14.50) }}"
                                           oninput="calcContractRateFromInputs()">
                                </div>
                                <small class="adj-field-hint">Standar kontrak vendor: $14.50 / MMBTU</small>
                            </div>

                            <div>
                                <div class="adj-field-label-row">
                                    <label for="input_cng_kurs_jisdor" class="adj-field-label">
                                        Kurs Rata-Rata JISDOR BI (Rp)
                                    </label>
                                    <div class="adj-label-actions">
                                        <button type="button"
                                                class="adj-btn-sync"
                                                id="btnSyncJisdorUtilitas"
                                                onclick="syncLatestJisdorUtilitas(true)"
                                                title="Sinkronkan kurs JISDOR Bank Indonesia terkini">
                                            <svg width="11" height="11" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                                            </svg>
                                            <span>Sync</span>
                                        </button>
                                        <a href="https://www.bi.go.id/id/statistik/informasi-kurs/jisdor/default.aspx"
                                           target="_blank"
                                           rel="noopener noreferrer"
                                           class="adj-link-ext"
                                           title="Cek Kurs di Bank Indonesia">
                                            <span>Web BI</span>
                                            <svg width="10" height="10" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
                                            </svg>
                                        </a>
                                    </div>
                                </div>
                                <div class="input-addon-group">
                                    <span class="addon-prefix">Rp</span>
                                    <input type="number" step="any" min="0"
                                           name="cng_kurs_jisdor"
                                           id="input_cng_kurs_jisdor"
                                           class="form-control addon-input-field"
                                           value="{{ old('cng_kurs_jisdor', $energiRates['cng_kurs_jisdor'] ?? 18138) }}"
                                           oninput="calcContractRateFromInputs()">
                                </div>
                                <small class="adj-field-hint" id="helpKursJisdorUtilitas">Referensi kurs rata-rata bulanan</small>
                            </div>

                            <div>
                                <label for="input_cng_tarif_resmi" class="adj-field-label">
                                    Tarif Acuan Terkonversi (Rp / MMBTU)
                                </label>
                                <div class="input-addon-group">
                                    <span class="addon-prefix">Rp</span>
                                    <input type="number" step="any" min="0"
                                           name="cng_tarif_baru"
                                           id="input_cng_tarif_resmi"
                                           class="form-control addon-input-field"
                                           value="{{ old('cng_tarif_baru', $tarifCngDefault) }}"
                                           oninput="onManualTarifResmiChange()">
                                </div>
                                <small class="adj-field-hint">Otomatis: USD &times; Kurs JISDOR (dapat diedit)</small>
                            </div>
                        </div>
                    </div>

                    {{-- BAGIAN 2: INPUT UTAMA TOTAL FAKTUR GAS & RINGKASAN METRIK --}}
                    <div>
                        <div class="adj-section-title" style="margin-bottom: 0.75rem;">
                            2. Total Tagihan Faktur Aktual &amp; Alokasi Biaya
                        </div>

                        <div class="adj-grid-invoice">
                            <div class="adj-invoice-box">
                                <div>
                                    <div class="adj-field-label-row" style="margin-bottom: 0.5rem;">
                                        <label for="input_total_cng_tagihan" class="adj-field-label">
                                            Total Faktur Tagihan Gas Bulan Ini
                                        </label>
                                        <span class="adj-card-badge">Input Aktual</span>
                                    </div>
                                    <div class="input-addon-group">
                                        <span class="addon-prefix addon-prefix-lg">Rp</span>
                                        <input type="number" step="1" min="0"
                                               name="total_cng_tagihan"
                                               id="input_total_cng_tagihan"
                                               class="form-control addon-input-field addon-input-lg"
                                               value="{{ old('total_cng_tagihan', round($modalTot['cng_nilai'] > 0 ? $modalTot['cng_nilai'] : ($modalTot['cng_mmbtu'] * $tarifCngDefault))) }}"
                                               oninput="recalculateLiveSimulation()">
                                    </div>
                                    <span class="adj-field-hint">
                                        Ketik nominal tagihan pada faktur/invoice vendor gas (PGN/Gagas/Vendor CNG).
                                    </span>
                                </div>

                                <div class="adj-helper-footer">
                                    <button type="button" onclick="applyContractRateToInvoice()" class="adj-btn-helper">
                                        <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                                        </svg>
                                        <span>Hitung dari Acuan Kontrak ($ &times; Kurs &times; Total MMBTU)</span>
                                    </button>
                                </div>
                            </div>

                            <div class="adj-stat-box">
                                <div>
                                    <span class="adj-stat-box-label">Total Pemakaian Fisik Gas</span>
                                    <div class="adj-stat-box-val">
                                        {{ number_format($modalTot['cng_mmbtu'], 2, ',', '.') }}
                                        <span class="adj-stat-box-unit">MMBTU</span>
                                    </div>
                                </div>
                                <div class="adj-stat-box-foot">
                                    Akumulasi {{ $prodDays->count() }} hari kerja di bulan {{ $monthsList[$month] ?? $month }} {{ $year }}
                                </div>
                            </div>

                            <div class="adj-stat-box">
                                <div>
                                    <div class="adj-field-label-row">
                                        <span class="adj-stat-box-label">Tarif Efektif Faktur Aktual</span>
                                        <span class="adj-card-badge">Actual Cost</span>
                                    </div>
                                    <div class="adj-stat-box-val" id="effective_cng_rate_display">
                                        Rp {{ number_format($modalTot['cng_mmbtu'] > 0 ? ($modalTot['cng_nilai'] / $modalTot['cng_mmbtu']) : $tarifCngDefault, 0, ',', '.') }}
                                    </div>
                                </div>
                                <div class="adj-stat-box-foot">
                                    Rumus: Total Faktur &divide; Total MMBTU Fisik
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- KARTU 2: TABEL SIMULASI ALOKASI HARIAN --}}
            <div class="adj-card">
                <div class="adj-card-header">
                    <div>
                        <h2 class="adj-card-title">Simulasi Alokasi Biaya Utilitas &amp; Dampak HPP Harian</h2>
                        <span class="adj-card-subtitle">
                            Pratinjau kalkulasi real-time pada {{ $prodDays->count() }} hari kerja ({{ $modalCount }} dokumen produksi)
                        </span>
                    </div>
                    <div class="adj-card-badge">
                        <span class="adj-status-dot"></span>
                        <span>Kalkulasi Real-Time Aktif</span>
                    </div>
                </div>

                <div class="adj-table-wrap">
                    <table class="table-compact-hpp" id="simGridTable"
                           data-month-wip="{{ (float) $modalTot['total_wip_qty'] }}"
                           data-month-mmbtu="{{ (float) $modalTot['cng_mmbtu'] }}"
                           data-month-days="{{ $prodDays->count() }}">
                        <thead>
                            <tr>
                                <th class="adj-cell-center" style="width: 45px;">No</th>
                                <th style="width: 155px;">Tanggal &amp; Hari</th>
                                <th class="adj-cell-right" style="width: 135px;">Output WIP (kg)</th>
                                <th class="adj-cell-right" style="width: 125px;">Gas (MMBTU)</th>
                                <th class="adj-cell-right" style="width: 155px;">Gas Eksisting</th>
                                <th class="adj-cell-right" style="width: 165px;">Gas Baru (Simulasi)</th>
                                <th class="adj-cell-right" style="width: 165px;">Estimasi HPP/Kg Baru</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($prodDays as $d)
                                <tr class="sim-data-row"
                                    data-wip="{{ (float) $d['total_wip_qty'] }}"
                                    data-mmbtu="{{ (float) $d['cng_mmbtu'] }}"
                                    data-old-cng="{{ (float) $d['cng_nilai'] }}"
                                    data-old-total-biaya="{{ (float) $d['total_biaya_produksi'] }}">
                                    <td class="adj-cell-center" style="color: #94a3b8; font-size: 0.775rem;">{{ $loop->iteration }}</td>
                                    <td>
                                        <strong style="color: #0f172a;">{{ date('d/m/Y', strtotime($d['date'])) }}</strong>
                                        <span style="font-size: 0.725rem; color: #64748b; margin-left: 0.25rem;">({{ $d['hari_nm'] }})</span>
                                    </td>
                                    <td class="adj-cell-right adj-cell-mono" style="font-weight: 700; color: #0f172a;">
                                        {{ number_format($d['total_wip_qty'], 2, ',', '.') }} kg
                                    </td>
                                    <td class="adj-cell-right adj-cell-mono" style="color: #475569;">
                                        {{ number_format($d['cng_mmbtu'], 2, ',', '.') }}
                                    </td>
                                    <td class="adj-cell-right adj-cell-mono" style="color: #64748b;">
                                        Rp {{ number_format($d['cng_nilai'], 0, ',', '.') }}
                                    </td>
                                    <td class="adj-cell-right adj-cell-mono cell-sim-cng" style="font-weight: 700; color: #0f172a;">
                                        Rp -
                                    </td>
                                    <td class="adj-cell-right adj-cell-mono cell-sim-hpp" style="font-weight: 800; color: #0f172a;">
                                        Rp -
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="2" class="adj-cell-center" style="color: #475569; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.04em;">
                                    TOTAL &amp; RATA-RATA:
                                </td>
                                <td class="adj-cell-right adj-cell-mono">
                                    {{ number_format($modalTot['total_wip_qty'], 2, ',', '.') }} kg
                                </td>
                                <td class="adj-cell-right adj-cell-mono">
                                    {{ number_format($modalTot['cng_mmbtu'], 2, ',', '.') }}
                                </td>
                                <td class="adj-cell-right adj-cell-mono" style="color: #64748b;">
                                    Rp {{ number_format($modalTot['cng_nilai'], 0, ',', '.') }}
                                </td>
                                <td class="adj-cell-right adj-cell-mono" id="foot_total_cng">
                                    Rp -
                                </td>
                                <td class="adj-cell-right adj-cell-mono" id="foot_avg_hpp">
                                    Rp -
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            {{-- STICKY BOTTOM ACTION DOCK --}}
            <div class="adj-sticky-dock">
                <div class="adj-dock-meta">
                    Periode aktif: <strong>{{ $monthsList[$month] ?? $month }} {{ $year }}</strong> &bull; {{ $prodDays->count() }} hari kerja produksi
                </div>

                <div class="adj-dock-actions">
                    <a href="{{ route('produksi.cng-monitoring', ['tahun' => $year, 'bulan' => $month]) }}" class="btn-dock-cancel">
                        Batal
                    </a>
                    <button type="button" onclick="openModalConfirmAdjust()" class="btn-dock-submit">
                        <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                        </svg>
                        <span>Simpan &amp; Terapkan Penyesuaian ke HPP</span>
                    </button>
                </div>
            </div>
        </form>
    @endif

    @include('produksi.partials.modal-confirm-adjust')
</div>
@endsection

@push('scripts')
    <script>
        window.adjustUtilitasConfig = {
            jisdorUrl: "{{ route('produksi.kurs-jisdor') }}"
        };
    </script>
    <script src="{{ asset('js/produksi/produksi-adjust-utilitas.js') }}?v={{ filemtime(public_path('js/produksi/produksi-adjust-utilitas.js')) }}"></script>
@endpush

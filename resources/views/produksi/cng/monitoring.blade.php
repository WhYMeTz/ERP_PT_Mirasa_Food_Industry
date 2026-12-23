@extends('layouts.app')

@section('title', 'Monitoring & Rekonsiliasi Gas CNG - PT Mirasa Food Industry')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/produksi/produksi-index.css') }}?v={{ filemtime(public_path('css/produksi/produksi-index.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/produksi/cng/cng-monitoring.css') }}?v={{ filemtime(public_path('css/produksi/cng/cng-monitoring.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/produksi/produksi-adjust-cng-harian.css') }}?v={{ filemtime(public_path('css/produksi/produksi-adjust-cng-harian.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/produksi/produksi-adjust-utilitas.css') }}?v={{ filemtime(public_path('css/produksi/produksi-adjust-utilitas.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/produksi/produksi-restore-initial.css') }}?v={{ filemtime(public_path('css/produksi/produksi-restore-initial.css')) }}">
@endpush

@section('content')
<div class="cng-page-wrapper">
    <nav class="cng-breadcrumb no-print" aria-label="Breadcrumb">
        <a href="{{ route('produksi.index') }}" class="cng-breadcrumb-link">Produksi</a>
        <span class="cng-breadcrumb-sep">/</span>
        <span class="cng-breadcrumb-current">Monitoring Gas CNG</span>
    </nav>

    <div class="cng-header-bar">
        <div>
            <div class="cng-header-kicker">Produksi</div>
            <h1 class="cng-page-title">
                Monitoring &amp; Rekonsiliasi Penggunaan Gas CNG
            </h1>
            <p class="cng-header-subtitle">
                Pusat pemantauan konsumsi energi gas harian dari HPP, analisis efisiensi mesin penggorengan (fryer), dan rekonsiliasi faktur tagihan vendor.
            </p>
        </div>

        <form action="{{ route('produksi.cng-monitoring') }}" method="GET" class="hpp-filter-form cng-filter-form">
            <input type="hidden" name="tab" id="cngFilterTabInput" value="{{ $activeTab }}">
            <select name="pabrik" class="hpp-select-control cng-select-pabrik" onchange="this.form.submit()" title="Pilih Lokasi / Entitas Pabrik">
                <option value="ALL" {{ ($pabrikFilter ?? 'ALL') === 'ALL' ? 'selected' : '' }}>Semua Lokasi Pabrik</option>
                @foreach(($entitasOptions ?? []) as $ent)
                    <option value="{{ $ent['code'] }}" {{ ($pabrikFilter ?? 'ALL') === $ent['code'] ? 'selected' : '' }}>
                        {{ $ent['label'] }}
                    </option>
                @endforeach
            </select>
            <select name="bulan" class="hpp-select-control cng-select-bulan" onchange="this.form.submit()">
                @foreach ($monthsList as $num => $nm)
                    <option value="{{ $num }}" {{ $num == $month ? 'selected' : '' }}>{{ $nm }}</option>
                @endforeach
            </select>
            <select name="tahun" class="hpp-select-control cng-select-tahun" onchange="this.form.submit()">
                @for ($y = date('Y'); $y >= 2024; $y--)
                    <option value="{{ $y }}" {{ $y == $year ? 'selected' : '' }}>Tahun {{ $y }}</option>
                @endfor
            </select>
            @if (Auth::user()?->canCreateProduksi())
                <a href="{{ route('produksi.adjust-cng-harian', ['tahun' => $year, 'bulan' => $month, 'pabrik' => $pabrikFilter ?? 'ALL']) }}"
                   class="btn-cng-action-outline">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                    <span>Adjust Gas Harian</span>
                </a>
                <a href="{{ route('produksi.adjust-utilitas', ['tahun' => $year, 'bulan' => $month]) }}"
                   class="btn-cng-action-dark">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"/></svg>
                    <span>Adjust Utilitas Bulanan</span>
                </a>
            @endif
        </form>
    </div>

    {{-- NOTIFIKASI SUKSES & ERROR --}}
    @if(session('success'))
        <div class="cng-alert-success">
            <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if(session('error'))
        <div class="cng-alert-error">
            <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    {{-- KARTU RINGKASAN EKSEKUTIF (EXECUTIVE METRIC CARDS) --}}
    @php
        $matchedEntOption = collect($entitasOptions ?? [])->firstWhere('code', $pabrikFilter ?? 'ALL');
        $pabrikLabel = ($pabrikFilter ?? 'ALL') === 'ALL'
            ? 'Semua Lokasi Pabrik'
            : ($matchedEntOption['name'] ?? (($pabrikFilter ?? '') === 'BMB' ? 'CV Bahtera Mandiri Bersama' : 'PT Mirasa Food Industry'));
    @endphp
    <div class="executive-stat-grid">
        {{-- METRIK 1: TOTAL KONSUMSI GAS --}}
        <div class="executive-stat-card">
            <div class="executive-stat-card-header">
                <div>
                    <span class="executive-stat-label">Total Konsumsi Gas</span>
                    <div class="executive-stat-value">
                        {{ number_format($totalMmbtu, 4, ',', '.') }} <span class="cng-stat-unit">MMBTU</span>
                    </div>
                </div>
                <div class="executive-stat-icon-box cng-icon-box-neutral">
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 18.657A8 8 0 016.343 7.343S7 9 9 10c0-2 .5-5 2.986-7C14 5 16.09 5.777 17.656 7.343A7.975 7.975 0 0120 13a7.975 7.975 0 01-2.343 5.657z"/></svg>
                </div>
            </div>
            <div class="executive-stat-subtext">
                {{ $pabrikLabel }} &bull; Rata-rata {{ number_format($avgMmbtuPerDay, 2, ',', '.') }} MMBTU/hari
            </div>
        </div>

        {{-- METRIK 2: TOTAL BEBAN BIAYA GAS --}}
        <div class="executive-stat-card">
            <div class="executive-stat-card-header">
                <div>
                    <span class="executive-stat-label">Total Beban Biaya Gas</span>
                    <div class="executive-stat-value">
                        Rp {{ number_format($totalNilaiRp, 0, ',', '.') }}
                    </div>
                </div>
                <div class="executive-stat-icon-box cng-icon-box-neutral">
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
            </div>
            <div class="executive-stat-subtext">
                Kapitalisasi HPP &bull; Rata-rata Rp {{ number_format($avgNilaiPerDay, 0, ',', '.') }}/hari
            </div>
        </div>

        {{-- METRIK 3: TOTAL OUTPUT WIP --}}
        <div class="executive-stat-card">
            <div class="executive-stat-card-header">
                <div>
                    <span class="executive-stat-label">Total Output Keripik (WIP)</span>
                    <div class="executive-stat-value">
                        {{ number_format($totalWipKg, 0, ',', '.') }} <span class="cng-stat-unit">kg</span>
                    </div>
                </div>
                <div class="executive-stat-icon-box cng-icon-box-neutral">
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                </div>
            </div>
            <div class="executive-stat-subtext">
                Hasil Penggorengan {{ $pabrikLabel }}
            </div>
        </div>

        {{-- METRIK 4: BIAYA GAS PER KG KERIPIK --}}
        @php
            $biayaPerKgWip = $totalWipKg > 0 ? ($totalNilaiRp / $totalWipKg) : 0;
            $mmbtuPerKgWip = $totalWipKg > 0 ? ($totalMmbtu / $totalWipKg) : 0;
        @endphp
        <div class="executive-stat-card">
            <div class="executive-stat-card-header">
                <div>
                    <span class="executive-stat-label">Biaya Gas per Kg Keripik</span>
                    <div class="executive-stat-value">
                        Rp {{ number_format($biayaPerKgWip, 0, ',', '.') }} <span class="cng-stat-unit">/ kg</span>
                    </div>
                </div>
                <div class="executive-stat-icon-box cng-icon-box-neutral">
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                </div>
            </div>
            <div class="executive-stat-subtext">
                Rasio fisik: {{ number_format($mmbtuPerKgWip, 4, ',', '.') }} MMBTU/kg keripik
            </div>
        </div>
    </div>

    @php
        $baseTabParams = [
            'tahun'  => $year,
            'bulan'  => $month,
            'pabrik' => $pabrikFilter ?? 'ALL',
        ];
        $riwayatCount = (int) ($gasAdjustmentCount ?? 0);
    @endphp
    <div class="cng-tab-bar no-print">
        <div class="cng-tab-switcher-wrap" role="tablist" aria-label="Tampilan Monitoring Gas CNG">
            <a href="{{ route('produksi.cng-monitoring', array_merge($baseTabParams, ['tab' => 'rangkuman'])) }}"
               id="tab_btn_rangkuman"
               class="cng-tab-btn {{ $activeTab === 'rangkuman' ? 'active' : '' }}"
               role="tab"
               aria-selected="{{ $activeTab === 'rangkuman' ? 'true' : 'false' }}"
               aria-controls="pane_rangkuman"
               data-tab="rangkuman">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M3 14h18M5 6h14a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2V8a2 2 0 012-2z"/></svg>
                <span>Rangkuman Pemakaian</span>
            </a>
            <a href="{{ route('produksi.cng-monitoring', array_merge($baseTabParams, ['tab' => 'riwayat'])) }}"
               id="tab_btn_riwayat"
               class="cng-tab-btn {{ $activeTab === 'riwayat' ? 'active' : '' }}"
               role="tab"
               aria-selected="{{ $activeTab === 'riwayat' ? 'true' : 'false' }}"
               aria-controls="pane_riwayat"
               data-tab="riwayat">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <span>Riwayat Penyesuaian</span>
                <span class="cng-tab-count {{ $riwayatCount > 0 ? 'has-items' : '' }}">{{ $riwayatCount }}</span>
            </a>
        </div>
    </div>

    <div class="cng-tab-pane {{ $activeTab === 'rangkuman' ? 'active' : '' }}"
         id="pane_rangkuman"
         role="tabpanel"
         aria-labelledby="tab_btn_rangkuman"
         @if($activeTab !== 'rangkuman') hidden @endif>
        @include('produksi.cng.partials.tab-rangkuman')
    </div>

    <div class="cng-tab-pane {{ $activeTab === 'riwayat' ? 'active' : '' }}"
         id="pane_riwayat"
         role="tabpanel"
         aria-labelledby="tab_btn_riwayat"
         @if($activeTab !== 'riwayat') hidden @endif>
        @include('produksi.cng.partials.tab-riwayat')
    </div>
</div>

@if (Auth::user()?->canCreateProduksi())
    @include('produksi.partials.modal-restore-initial')
@endif
@endsection

@push('scripts')
    <script src="{{ asset('js/produksi/cng/cng-monitoring.js') }}?v={{ filemtime(public_path('js/produksi/cng/cng-monitoring.js')) }}"></script>
    @if (Auth::user()?->canCreateProduksi())
        <script src="{{ asset('js/produksi/produksi-restore-initial.js') }}?v={{ filemtime(public_path('js/produksi/produksi-restore-initial.js')) }}"></script>
    @endif
@endpush

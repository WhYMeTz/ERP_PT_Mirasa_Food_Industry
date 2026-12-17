@extends('layouts.app')

@section('title', 'Monitoring & Rekonsiliasi Gas CNG - PT Mirasa Food Industry')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/produksi/produksi-index.css') }}?v={{ filemtime(public_path('css/produksi/produksi-index.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/produksi/cng/cng-monitoring.css') }}?v={{ filemtime(public_path('css/produksi/cng/cng-monitoring.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/produksi/produksi-adjust-cng-harian.css') }}?v={{ filemtime(public_path('css/produksi/produksi-adjust-cng-harian.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/produksi/produksi-adjust-utilitas.css') }}?v={{ filemtime(public_path('css/produksi/produksi-adjust-utilitas.css')) }}">
@endpush

@section('content')
<div style="margin-bottom: 1.25rem;">
    <a href="{{ route('produksi.rekap', ['tahun' => $year, 'bulan' => $month]) }}" 
       style="color: #64748b; text-decoration: none; font-size: 0.85rem; display: inline-flex; align-items: center; gap: 0.35rem; margin-bottom: 0.45rem; font-weight: 600; transition: color 0.15s ease-in-out;"
       onmouseover="this.style.color='#0f172a'" 
       onmouseout="this.style.color='#64748b'"
       title="Kembali ke Buku Rekapitulasi HPP">
        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
        <span>Kembali ke Buku Rekapitulasi HPP</span>
    </a>

    <div style="margin-bottom: 0.5rem;">
        <div style="font-size: 0.6875rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.08em; color: #64748b; margin-bottom: 0.25rem;">Produksi</div>
        <h1 style="font-size: 1.625rem; font-weight: 700; color: #0f172a; margin: 0; letter-spacing: -0.025em; line-height: 1.25;">
            Monitoring &amp; Rekonsiliasi Penggunaan Gas CNG
        </h1>
        <p style="margin: 0.25rem 0 0 0; font-size: 0.825rem; color: #64748b;">
            Pusat pemantauan konsumsi energi gas harian dari HPP, analisis efisiensi mesin penggorengan (fryer), dan rekonsiliasi faktur tagihan vendor.
        </p>
    </div>
</div>

{{-- NOTIFIKASI SUKSES & ERROR --}}
@if(session('success'))
    <div style="background: #ecfdf5; border: 1.5px solid #a7f3d0; border-radius: 8px; padding: 0.85rem 1.25rem; color: #065f46; margin-bottom: 1.25rem; font-size: 0.875rem; font-weight: 600; display: flex; align-items: center; gap: 0.5rem;">
        <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        <span>{{ session('success') }}</span>
    </div>
@endif

@if(session('error'))
    <div style="background: #fef2f2; border: 1.5px solid #fecaca; border-radius: 8px; padding: 0.85rem 1.25rem; color: #991b1b; margin-bottom: 1.25rem; font-size: 0.875rem; font-weight: 600; display: flex; align-items: center; gap: 0.5rem;">
        <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        <span>{{ session('error') }}</span>
    </div>
@endif

{{-- ═════════════════════════════════════════════════════════════
     TOOLBAR KONTROL: TAB ENTITAS PABRIK & FILTER PERIODE BULANAN PROPOSIONAL
     ═════════════════════════════════════════════════════════════ --}}
<div style="margin-bottom: 1.25rem; display: flex; justify-content: flex-end; align-items: center; flex-wrap: wrap; gap: 0.75rem;">
    <form action="{{ route('produksi.cng-monitoring') }}" method="GET" class="hpp-filter-form" style="display: flex; gap: 0.5rem; align-items: center; margin: 0; flex-wrap: wrap;">
        <input type="hidden" name="tab" value="{{ $activeTab }}">
        <select name="pabrik" class="hpp-select-control" style="height: 38px; font-size: 0.825rem; font-weight: 700; padding: 0.35rem 0.85rem;" onchange="this.form.submit()" title="Pilih Lokasi / Entitas Pabrik">
            <option value="ALL" {{ ($pabrikFilter ?? 'ALL') === 'ALL' ? 'selected' : '' }}>Semua Lokasi Pabrik</option>
            @foreach(($entitasOptions ?? []) as $ent)
                <option value="{{ $ent['code'] }}" {{ ($pabrikFilter ?? 'ALL') === $ent['code'] ? 'selected' : '' }}>
                    {{ $ent['label'] }}
                </option>
            @endforeach
        </select>
        <select name="bulan" class="hpp-select-control" style="min-width: 140px; height: 38px; font-size: 0.825rem; font-weight: 700; padding: 0.35rem 0.85rem;" onchange="this.form.submit()">
            @foreach ($monthsList as $num => $nm)
                <option value="{{ $num }}" {{ $num == $month ? 'selected' : '' }}>{{ $nm }}</option>
            @endforeach
        </select>
        <select name="tahun" class="hpp-select-control" style="min-width: 100px; height: 38px; font-size: 0.825rem; font-weight: 700; padding: 0.35rem 0.85rem;" onchange="this.form.submit()">
            @for ($y = date('Y'); $y >= 2024; $y--)
                <option value="{{ $y }}" {{ $y == $year ? 'selected' : '' }}>Tahun {{ $y }}</option>
            @endfor
        </select>
    </form>
</div>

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
                    {{ number_format($totalMmbtu, 4, ',', '.') }} <span style="font-size: 0.85rem; font-weight: 600; color: #64748b;">MMBTU</span>
                </div>
            </div>
            <div class="executive-stat-icon-box" style="background: #f1f5f9; color: #475569;">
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
                <span class="executive-stat-label" style="color: #0284c7;">Total Beban Biaya Gas</span>
                <div class="executive-stat-value" style="color: #0284c7;">
                    Rp {{ number_format($totalNilaiRp, 0, ',', '.') }}
                </div>
            </div>
            <div class="executive-stat-icon-box" style="background: #e0f2fe; color: #0284c7;">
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
                <span class="executive-stat-label" style="color: #059669;">Total Output Keripik (WIP)</span>
                <div class="executive-stat-value" style="color: #059669;">
                    {{ number_format($totalWipKg, 0, ',', '.') }} <span style="font-size: 0.85rem; font-weight: 600; color: #64748b;">kg</span>
                </div>
            </div>
            <div class="executive-stat-icon-box" style="background: #d1fae5; color: #059669;">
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
                    Rp {{ number_format($biayaPerKgWip, 0, ',', '.') }} <span style="font-size: 0.85rem; font-weight: 600; color: #64748b;">/ kg</span>
                </div>
            </div>
            <div class="executive-stat-icon-box" style="background: #f1f5f9; color: #475569;">
                <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
            </div>
        </div>
        <div class="executive-stat-subtext">
            Rasio fisik: {{ number_format($mmbtuPerKgWip, 4, ',', '.') }} MMBTU/kg keripik
        </div>
    </div>
</div>

{{-- LANGSUNG TAMPILKAN TABEL RANGKUMAN PEMAKAIAN HARIAN --}}
<div class="cng-tab-pane active" id="pane_rangkuman" style="display: block;">
    @include('produksi.cng.partials.tab-rangkuman')
</div>
@endsection

@push('scripts')
    <script src="{{ asset('js/produksi/cng/cng-monitoring.js') }}?v={{ filemtime(public_path('js/produksi/cng/cng-monitoring.js')) }}"></script>
@endpush

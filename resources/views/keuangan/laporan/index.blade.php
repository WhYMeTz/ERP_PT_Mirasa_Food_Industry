@extends('layouts.app')

@section('title', 'Laporan Keuangan - Executive Hub')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/keuangan/laporan/laporan.css') }}">
@endpush

@section('content')
<div class="content-header" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.85rem; flex-wrap: wrap; gap: 0.5rem;">
    <div>
        <h1 style="font-size: 1.25rem; font-weight: 800; color: #0f172a; margin: 0; display: flex; align-items: center; gap: 0.5rem;">
            <span>📊</span> <span>Laporan Keuangan Komprehensif</span>
        </h1>
        <p style="font-size: 0.775rem; color: #64748b; margin: 0.2rem 0 0 0;">
            Pusat laporan kinerja akuntansi, laba rugi, neraca posisi keuangan, dan likuiditas kas PT Mirasa Food Industry
        </p>
    </div>
</div>

<div class="laporan-container">
    {{-- Navigasi Tab --}}
    @include('keuangan.laporan.partials.nav-tabs')

    {{-- Filter Bar --}}
    @include('keuangan.laporan.partials.header-filter')

    {{-- Isi ringkasan: dipakai bersama ERP & Portal Pimpinan --}}
    @include('keuangan.laporan.partials.ringkasan')
</div>
@endsection

@push('scripts')
    <script src="{{ asset('js/keuangan/laporan/laporan.js') }}"></script>
@endpush


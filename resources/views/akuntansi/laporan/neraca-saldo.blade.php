@extends('layouts.app')

@section('title', 'Neraca Saldo (Trial Balance)')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/akuntansi/laporan/laporan.css') }}">
@endpush

@section('content')
<div class="content-header no-print" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.85rem; flex-wrap: wrap; gap: 0.5rem;">
    <div>
        <div style="display: flex; align-items: center; gap: 0.5rem;">
            <a href="{{ route('keuangan.laporan.index') }}" style="color: #64748b; text-decoration: none; font-size: 0.825rem; font-weight: 600;">
                &larr; Hub Laporan
            </a>
            <span style="color: #cbd5e1;">/</span>
            <h1 style="font-size: 1.25rem; font-weight: 800; color: #0f172a; margin: 0;">
                📑 Neraca Saldo (Trial Balance)
            </h1>
        </div>
        <p style="font-size: 0.775rem; color: #64748b; margin: 0.2rem 0 0 0;">
            Verifikasi Keseimbangan Akuntansi Seluruh Buku Besar Akun &bull; Periode {{ $dateInfo['label'] }}
        </p>
    </div>
</div>

<div class="laporan-container">
    {{-- Navigasi Tab --}}
    @include('akuntansi.laporan.partials.nav-tabs')

    {{-- Filter Bar --}}
    @include('akuntansi.laporan.partials.header-filter', [
        'tableExportId' => 'tableNeracaSaldo',
        'exportFilename' => 'Trial_Balance_PT_Mirasa_' . $dateInfo['start_date'] . '_' . $dateInfo['end_date'] . '.csv'
    ])

    @include('akuntansi.laporan.partials.isi-neraca-saldo')
</div>
@endsection

@push('scripts')
    <script src="{{ asset('js/akuntansi/laporan/laporan.js') }}"></script>
@endpush


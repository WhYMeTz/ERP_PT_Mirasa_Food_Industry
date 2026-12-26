@extends('layouts.app')

@section('title', 'Rekapitulasi & Laporan Penjualan - ERP PT Mirasa')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/gudang/po/po-index.css') }}?v={{ file_exists(public_path('css/gudang/po/po-index.css')) ? filemtime(public_path('css/gudang/po/po-index.css')) : time() }}">
    <link rel="stylesheet" href="{{ asset('css/penjualan/so/so-index.css') }}?v={{ file_exists(public_path('css/penjualan/so/so-index.css')) ? filemtime(public_path('css/penjualan/so/so-index.css')) : time() }}">
    <link rel="stylesheet" href="{{ asset('css/penjualan/laporan/laporan-index.css') }}?v={{ filemtime(public_path('css/penjualan/laporan/laporan-index.css')) }}">
@endpush

@section('content')
    @include('penjualan.laporan._content', [
        'baseRoute' => 'penjualan.laporan.index',
        'isExecutive' => false,
    ])
    @include('penjualan.partials.modal-preview-pdf')
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
    <script>
        window.lapChartData = {
            trend: @json($trendChart),
            channels: {
                po: {{ (float) ($metrics['po_omzet'] ?? 0) }},
                direct: {{ (float) ($metrics['direct_omzet'] ?? 0) }},
                bp: {{ (float) ($metrics['bp_omzet'] ?? 0) }}
            },
            palette: {
                po: '#0f172a',
                direct: '#3b82f6',
                bp: '#93c5fd'
            }
        };
    </script>
    <script src="{{ asset('js/penjualan/laporan/laporan-index.js') }}?v={{ filemtime(public_path('js/penjualan/laporan/laporan-index.js')) }}"></script>
@endpush

@php
    $custKlasifikasi = strtoupper(trim((string) ($order->customer?->klasifikasi ?? '')));
    $isIfmOrder = ($isIfm ?? false) || $custKlasifikasi === 'IFM';
    $isIdmOrder = ($isIdm ?? false) || $custKlasifikasi === 'IDM';
    $isAlfaOrder = ($isAlfaMidi ?? false) || in_array($custKlasifikasi, ['MIDI_ALFA', 'IDM_ALFA'], true);
@endphp
@if($isIfmOrder)
    @include('penjualan.so.pdf_surat_jalan_ifm')
@elseif($isIdmOrder)
    @include('penjualan.so.pdf_surat_jalan_idm')
@elseif($isAlfaOrder)
    @include('penjualan.so.pdf_surat_jalan_alfa')
@elseif(!empty($isPpn) && $isPpn)
    @include('penjualan.so.pdf_surat_jalan_ppn')
@else
    @include('penjualan.so.pdf_surat_jalan_non_ppn')
@endif


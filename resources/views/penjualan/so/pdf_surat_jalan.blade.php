@php
    $custKlasifikasi = strtoupper(trim((string) ($order->customer?->klasifikasi ?? '')));
    $sjLayoutCd = strtoupper(trim((string) ($order->customer?->surat_jalan_layout_cd ?? '')));
    $isIfmOrder = ($isIfm ?? false) || $sjLayoutCd === 'IFM' || $custKlasifikasi === 'IFM';
    $isIdmOrder = ($isIdm ?? false) || $sjLayoutCd === 'IDM' || $custKlasifikasi === 'IDM';
    $isAlfaOrder = ($isAlfaMidi ?? false) || $sjLayoutCd === 'ALFA' || in_array($custKlasifikasi, ['MIDI_ALFA', 'IDM_ALFA'], true);
    $isSalesPpnOrder = $sjLayoutCd === 'SALES' && !empty($isPpn);
    $isSalesNonPpnOrder = ($sjLayoutCd === 'SALES_NON_PPN') || ($sjLayoutCd === 'SALES' && empty($isPpn));
@endphp
@if($isIfmOrder)
    @include('penjualan.so.pdf_surat_jalan_ifm')
@elseif($isIdmOrder)
    @include('penjualan.so.pdf_surat_jalan_idm')
@elseif($isAlfaOrder)
    @include('penjualan.so.pdf_surat_jalan_alfa')
@elseif($isSalesPpnOrder)
    @include('penjualan.so.pdf_surat_jalan_sales_ppn')
@elseif($isSalesNonPpnOrder)
    @include('penjualan.so.pdf_surat_jalan_sales')
@elseif(!empty($isPpn) && $isPpn)
    @include('penjualan.so.pdf_surat_jalan_ppn')
@else
    @include('penjualan.so.pdf_surat_jalan_non_ppn')
@endif


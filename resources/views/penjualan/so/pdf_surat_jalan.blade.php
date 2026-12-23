@php
    $resolvedSj = \App\Models\MasterData\MstCustomer::resolveSuratJalanLayoutFor(
        $order->customer ?? null,
        !empty($isPpn)
    );
@endphp
@include($resolvedSj['view'])

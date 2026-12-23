@php
    $revisiCount = $pakai->revisiLogs ? $pakai->revisiLogs->count() : 0;
@endphp
<div class="pk-card pk-card-revisi-history no-print">
    <div class="pk-card-header">
        <h3 class="pk-card-title">
            <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <span>Riwayat Perubahan &amp; Audit Trail</span>
            <span class="pk-card-subtitle">(Koreksi Verifikasi &amp; Revisi)</span>
        </h3>
        @if($revisiCount > 0)
            <span class="pk-badge pk-badge-amber">
                {{ $revisiCount }} Kali Revisi
            </span>
        @else
            <span class="pk-badge pk-badge-neutral">
                Versi Orisinal
            </span>
        @endif
    </div>

    @include('gudang.pemakaian.partials.revisi-history-content')
</div>

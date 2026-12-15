@php
    $currentQcReturId = old('retur_id', $qc->retur_id ?? request('retur_id'));
    $currentQcReturObj = (isset($qc) && $qc?->retur) ? $qc->retur : null;
@endphp
<div id="qcReturReplaceWrap" class="form-group qc-retur-replace-wrap {{ $currentQcReturId ? '' : 'is-hidden' }}">
    <div class="qc-retur-replace-header">
        <label for="qcReturSelect" class="qc-retur-replace-label">
            Referensi Retur Kirim Ulang (REPLACE) <span class="qc-retur-replace-opt">(Opsional)</span>
        </label>
        <div class="qc-retur-replace-meta">
            <span id="qcReturLockedBadge" class="qc-retur-locked-badge is-hidden">Terkunci</span>
            <span id="qcReturReplaceInfo" class="qc-retur-replace-info"></span>
        </div>
    </div>
    <select name="retur_id" id="qcReturSelect" class="form-control qc-retur-replace-select"
        data-open-replace-url="{{ route('gudang.retur.open_replace') }}"
        data-initial-retur-id="{{ $currentQcReturId }}">
        <option value="">-- Tidak Ditautkan ke Retur --</option>
        @if ($currentQcReturObj)
            <option value="{{ $currentQcReturObj->retur_id }}" selected>
                {{ $currentQcReturObj->retur_no }} ({{ $currentQcReturObj->retur_tgl ? $currentQcReturObj->retur_tgl->format('d/m/Y') : '-' }} - {{ $currentQcReturObj->replace_status ?? 'OPEN' }})
            </option>
        @endif
    </select>
    <input type="hidden" id="qcReturIdLockedHidden" value="{{ $currentQcReturId ?? '' }}">
    <div id="qcReturInfoBanner" class="qc-retur-info-banner is-hidden" aria-live="polite"></div>
</div>

@once
    @push('styles')
        <link rel="stylesheet" href="{{ asset('css/gudang/qc/common/qc-retur-replace.css') }}?v={{ filemtime(public_path('css/gudang/qc/common/qc-retur-replace.css')) }}">
    @endpush
    @push('scripts')
        <script src="{{ asset('js/gudang/qc/common/qc-retur-replace.js') }}?v={{ filemtime(public_path('js/gudang/qc/common/qc-retur-replace.js')) }}"></script>
    @endpush
@endonce

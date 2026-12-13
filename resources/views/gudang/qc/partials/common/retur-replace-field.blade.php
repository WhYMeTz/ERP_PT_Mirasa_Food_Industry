@php
    $currentQcReturId = old('retur_id', $qc->retur_id ?? request('retur_id'));
    $currentQcReturObj = (isset($qc) && $qc?->retur) ? $qc->retur : null;
@endphp
<div id="qcReturReplaceWrap" class="form-group" style="margin-bottom: 0; display: {{ $currentQcReturId ? 'block' : 'none' }}; background: #ffffff; border: 1px solid #cbd5e1; border-radius: 8px; padding: 0.65rem 0.75rem;">
    <div style="display: flex; justify-content: space-between; align-items: center; gap: 0.5rem; margin-bottom: 0.35rem; flex-wrap: wrap;">
        <label for="qcReturSelect" style="font-size: 0.78rem; font-weight: 700; color: #0f172a; margin: 0;">
            Referensi Retur Kirim Ulang (REPLACE) <span style="font-size: 0.72rem; color: #64748b; font-weight: normal;">(Opsional)</span>
        </label>
        <span id="qcReturReplaceInfo" style="font-size: 0.7rem; color: #475569; font-weight: 600;"></span>
    </div>
    <select name="retur_id" id="qcReturSelect" class="form-control"
        data-open-replace-url="{{ route('gudang.retur.open_replace') }}"
        data-initial-retur-id="{{ $currentQcReturId }}"
        style="font-weight: 600; font-size: 0.82rem; width: 100%; box-sizing: border-box;">
        <option value="">-- Tidak Ditautkan ke Retur --</option>
        @if ($currentQcReturObj)
            <option value="{{ $currentQcReturObj->retur_id }}" selected>
                {{ $currentQcReturObj->retur_no }} ({{ $currentQcReturObj->retur_tgl ? $currentQcReturObj->retur_tgl->format('d/m/Y') : '-' }} - {{ $currentQcReturObj->replace_status ?? 'OPEN' }})
            </option>
        @endif
    </select>
</div>

@once
    @push('scripts')
        <script src="{{ asset('js/gudang/qc/common/qc-retur-replace.js') }}?v={{ filemtime(public_path('js/gudang/qc/common/qc-retur-replace.js')) }}"></script>
    @endpush
@endonce

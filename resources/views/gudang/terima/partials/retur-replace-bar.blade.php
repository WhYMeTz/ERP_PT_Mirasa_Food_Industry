@php
    $currentReturId = old('retur_id', $isEdit ? ($terima->retur_id ?? null) : request('retur_id'));
    $currentReturObj = ($isEdit && isset($terima) && $terima?->retur) ? $terima->retur : null;
@endphp
<div id="returReplaceBar" style="display: {{ $currentReturId ? 'flex' : 'none' }}; align-items: center; justify-content: space-between; gap: 0.75rem; flex-wrap: wrap; padding: 0.65rem 0.85rem; background: #f8fafc; border-top: 1px solid #e2e8f0;">
    <div style="display: flex; align-items: center; gap: 0.5rem; min-width: 240px; flex: 1;">
        <span style="display: inline-flex; align-items: center; justify-content: center; width: 24px; height: 24px; border-radius: 6px; background: #e2e8f0; color: #0f172a; flex-shrink: 0;">
            <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
        </span>
        <label for="retur_id" class="po-field-label" style="margin-bottom: 0; white-space: nowrap; color: #0f172a;">
            Referensi Retur Kirim Ulang (REPLACE)
        </label>
        <select id="retur_id" name="retur_id" class="po-field-select" onchange="onReturReplaceSelected(this.value)" style="max-width: 460px;">
            <option value="">-- Tidak Ditautkan ke Retur --</option>
            @if ($currentReturObj)
                <option value="{{ $currentReturObj->retur_id }}" selected>
                    {{ $currentReturObj->retur_no }} ({{ $currentReturObj->retur_tgl ? $currentReturObj->retur_tgl->format('d/m/Y') : '-' }} - {{ $currentReturObj->replace_status ?? 'OPEN' }})
                </option>
            @endif
        </select>
        <input type="hidden" id="retur_id_locked_hidden" value="{{ $currentReturId ?? '' }}">
        <span id="returLockedBadge" class="retur-locked-badge" style="display: none;">Terkunci</span>
    </div>
    <div id="returReplaceInfo" style="font-size: 0.75rem; color: #475569; font-weight: 600;"></div>
</div>

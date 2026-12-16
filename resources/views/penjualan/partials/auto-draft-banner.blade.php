@php
    $bannerId = $bannerId ?? 'erpDraftRestoreBanner';
    $textId = $textId ?? null;
    $message = $message ?? 'Draft pengisian formulir sebelumnya dipulihkan secara otomatis.';
    $onDiscard = $onDiscard ?? 'window.discardErpFormDraft && window.discardErpFormDraft()';
@endphp

@once
    <style>
        .erp-draft-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            padding: 3px 10px;
            border-radius: 9999px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            color: #475569;
            font-size: 0.72rem;
            font-weight: 600;
            line-height: 1.25;
        }
        .erp-draft-dot {
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: #10b981;
            flex-shrink: 0;
        }
        .erp-draft-banner {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 0.65rem 1rem;
            margin-bottom: 1rem;
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.03);
        }
        .erp-draft-banner-info {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.8125rem;
            color: #334155;
            font-weight: 500;
        }
        .erp-draft-banner-info svg {
            color: #64748b;
            flex-shrink: 0;
        }
        .erp-draft-discard-btn {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            color: #dc2626;
            font-size: 0.775rem;
            font-weight: 600;
            padding: 0.3rem 0.75rem;
            border-radius: 7px;
            cursor: pointer;
            white-space: nowrap;
            transition: all 0.15s ease;
        }
        .erp-draft-discard-btn:hover {
            background: #fef2f2;
            border-color: #fecaca;
        }
    </style>
@endonce

<div id="{{ $bannerId }}" class="erp-draft-banner" style="display: none;" role="status">
    <div class="erp-draft-banner-info">
        <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
        </svg>
        <span @if(!empty($textId)) id="{{ $textId }}" @endif>{{ $message }}</span>
    </div>
    <button type="button" class="erp-draft-discard-btn" onclick="{{ $onDiscard }}">
        Buang Draft
    </button>
</div>

<style>
    .cust-btn-pill-outline {
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
        padding: 0.52rem 1.1rem;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 9999px;
        font-size: 0.8125rem;
        font-weight: 600;
        color: #0f172a;
        text-decoration: none;
        cursor: pointer;
        transition: background 0.15s ease, border-color 0.15s ease;
    }
    .cust-btn-pill-outline:hover {
        background: #f8fafc;
        border-color: #cbd5e1;
        color: #0f172a;
    }
    .cust-btn-pill-dark {
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
        padding: 0.52rem 1.2rem;
        background: #0f172a;
        border: 1px solid #0f172a;
        border-radius: 9999px;
        font-size: 0.8125rem;
        font-weight: 600;
        color: #ffffff;
        text-decoration: none;
        cursor: pointer;
        transition: background 0.15s ease;
    }
    .cust-btn-pill-dark:hover {
        background: #1e293b;
        border-color: #1e293b;
        color: #ffffff;
    }
</style>

@if (Auth::user()?->canCreateMasterCustomer() && Auth::user()?->canEditMasterCustomer())
    <button type="button" class="cust-btn-pill-outline" onclick="openModal('modalImportCustomer')">
        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
        <span>Import Excel</span>
    </button>
@endif
<a href="{{ url('master-customer/export') . '?' . http_build_query(request()->only('search')) }}" class="cust-btn-pill-outline" title="Export ke Excel">
    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
    <span>Export Excel</span>
</a>
@foreach ($errors->get('file') as $message)
    <small style="color: #dc2626; flex-basis: 100%; order: 1; text-align: right;">{{ $message }}</small>
@endforeach

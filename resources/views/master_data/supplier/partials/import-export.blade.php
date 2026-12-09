<style>
    .btn-tool, .btn-tool ~ .btn-primary { display: inline-flex; align-items: center; gap: 0.6rem; height: 40px; margin: 0;
        padding: 0 1rem 0 0.45rem; border: 1px solid; border-radius: 10px; font-size: 0.875rem; font-weight: 700;
        text-decoration: none; cursor: pointer; transition: transform .15s, box-shadow .15s; }
    .btn-tool:hover, .btn-tool ~ .btn-primary:hover { transform: translateY(-1px); box-shadow: 0 4px 10px rgba(15, 23, 42, .12); }
    .btn-tool .ico, .btn-tool ~ .btn-primary svg { width: 28px; height: 28px; padding: 6px; border-radius: 7px; color: #fff; }
    .btn-import { background: #ecfdf5; border-color: #a7f3d0; color: #047857; }
    .btn-import .ico { background: #10b981; }
    .btn-export { background: #eff6ff; border-color: #bfdbfe; color: #1d4ed8; }
    .btn-export .ico { background: #3b82f6; }
    .btn-tool ~ .btn-primary { position: relative; margin-left: 1.1rem; background: linear-gradient(135deg, #0ea5e9, #0369a1); border-color: #0369a1; color: #fff; }
    .btn-tool ~ .btn-primary svg { background: rgba(255, 255, 255, .2); }
    .btn-tool ~ .btn-primary::before { content: ""; position: absolute; left: -0.85rem; top: 7px; bottom: 7px; width: 1px; background: #e2e8f0; }
</style>

@if (Auth::user()?->canCreateMasterSupplier() && Auth::user()?->canEditMasterSupplier())
    <button type="button" class="btn-tool btn-import" onclick="openModal('modalImportSupplier')"><svg class="ico" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M8 12l4 4 4-4M12 16V4"/></svg> Import Excel</button>
@endif
<a href="{{ url('master-supplier/export') . '?' . http_build_query(request()->only(['search', 'jenis', 'kota', 'top'])) }}" class="btn-tool btn-export" title="Export ke Excel">
    <svg class="ico" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M16 8l-4-4-4 4M12 4v12"/></svg> Export Excel
</a>
@foreach ($errors->get('file') as $message)
    <small style="color: #dc2626; flex-basis: 100%; order: 1; text-align: right;">{{ $message }}</small>
@endforeach

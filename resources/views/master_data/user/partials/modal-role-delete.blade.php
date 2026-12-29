{{-- MODAL KONFIRMASI HAPUS PERAN (ALIGNED WITH MASTER DATA BARANG STANDARD) --}}
<div id="modalDeleteRole" class="modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="modalDeleteRoleTitle">
    <div class="modal-dialog brg-modal-dialog" style="max-width: 440px;">
        <div class="brg-modal-header">
            <div class="brg-modal-title-wrap">
                <span class="brg-modal-icon" style="background: #fef2f2; color: #dc2626; border-color: #fecaca;">
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                </span>
                <div>
                    <h2 id="modalDeleteRoleTitle" class="brg-modal-title">Hapus Peran Kustom</h2>
                    <p class="brg-modal-subtitle">Konfirmasi penonaktifan peran dari sistem</p>
                </div>
            </div>
            <button type="button" class="brg-modal-close" onclick="closeModal('modalDeleteRole')" aria-label="Tutup modal">
                <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <form id="formDeleteRole" method="POST" action="">
            @csrf
            @method('DELETE')
            <div class="brg-modal-body">
                <p style="font-size: 0.8125rem; color: #475569; margin: 0 0 0.85rem;">
                    Apakah Anda yakin ingin menonaktifkan peran berikut dari sistem?
                </p>
                <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 0.85rem 1rem; margin-bottom: 0.85rem;">
                    <div style="font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-weight: 700; color: #0f172a; font-size: 0.8125rem;" id="deleteRoleCode"></div>
                    <div style="font-weight: 600; color: #334155; font-size: 0.875rem; margin-top: 0.2rem;" id="deleteRoleName"></div>
                </div>
                <div id="deleteRoleWarning">
                    <small style="color: #dc2626; font-size: 0.75rem; display: block; line-height: 1.45;">
                        Peran yang dihapus tidak akan muncul lagi pada pilihan pembuatan akun baru maupun matriks perizinan.
                    </small>
                </div>
            </div>

            <div class="brg-modal-footer">
                <button type="button" class="brg-btn-secondary" onclick="closeModal('modalDeleteRole')">Batal</button>
                <button type="submit" id="btnConfirmDeleteRole" class="brg-btn-primary" style="background: #dc2626; border-color: #dc2626;">
                    Ya, Hapus Peran
                </button>
            </div>
        </form>
    </div>
</div>

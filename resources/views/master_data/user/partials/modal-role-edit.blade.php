{{-- MODAL EDIT DATA PERAN (ALIGNED WITH MASTER DATA BARANG STANDARD) --}}
<div id="modalEditRole" class="modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="modalEditRoleTitle">
    <div class="modal-dialog brg-modal-dialog" style="max-width: 520px;">
        <div class="brg-modal-header">
            <div class="brg-modal-title-wrap">
                <span class="brg-modal-icon">
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                    </svg>
                </span>
                <div>
                    <h2 id="modalEditRoleTitle" class="brg-modal-title">Edit Data Peran</h2>
                    <p class="brg-modal-subtitle">Perbarui nama tampilan dan deskripsi tanggung jawab peran</p>
                </div>
            </div>
            <button type="button" class="brg-modal-close" onclick="closeModal('modalEditRole')" aria-label="Tutup modal">
                <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <form id="formEditRole" method="POST" novalidate>
            @csrf
            @method('PUT')
            <div class="brg-modal-body">
                <div class="brg-form-group">
                    <label for="edit_role_code" class="brg-form-label">Kode Peran</label>
                    <input type="text"
                           id="edit_role_code"
                           class="brg-form-control brg-mono-input"
                           style="background: #f8fafc; color: #64748b; cursor: not-allowed;"
                           readonly>
                    <small class="brg-form-hint">Kode peran adalah identifier unik sistem dan tidak dapat diubah.</small>
                </div>

                <div class="brg-form-group">
                    <label for="edit_role_name" class="brg-form-label">Nama Peran Lengkap <span class="brg-required">*</span></label>
                    <input type="text" id="edit_role_name" name="role_nm" class="brg-form-control" required oninput="clearRoleFieldError(this)">
                    <div class="field-error-text" data-error-for="edit_role_name"></div>
                </div>

                <div class="brg-form-group" style="margin-bottom: 0;">
                    <label for="edit_role_desc" class="brg-form-label">Deskripsi &amp; Tanggung Jawab</label>
                    <textarea id="edit_role_desc"
                              name="desc_txt"
                              class="brg-form-control"
                              rows="3"
                              style="height: auto; padding-top: 0.55rem; padding-bottom: 0.55rem;"></textarea>
                </div>
            </div>

            <div class="brg-modal-footer">
                <button type="button" class="brg-btn-secondary" onclick="resetRoleFormErrors('formEditRole'); closeModal('modalEditRole')">Batal</button>
                <button type="submit" class="brg-btn-primary">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<script>
    (function () {
        const form = document.getElementById('formEditRole');
        if (!form) return;
        form.addEventListener('submit', function (e) {
            const nameEl = document.getElementById('edit_role_name');
            if (typeof clearRoleFieldError === 'function') clearRoleFieldError(nameEl);
            if (!nameEl.value.trim()) {
                e.preventDefault();
                const msg = 'Nama peran lengkap wajib diisi.';
                if (typeof setRoleFieldError === 'function') {
                    setRoleFieldError(nameEl, msg);
                }
                if (typeof window.showErpToast === 'function') {
                    window.showErpToast({
                        type: 'error',
                        title: 'Periksa Isian Formulir',
                        items: [msg],
                        duration: 7000,
                    });
                }
                nameEl.focus();
            }
        });
    })();
</script>

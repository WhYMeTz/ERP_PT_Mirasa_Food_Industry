{{-- MODAL EDIT SATUAN (OBSIDIAN SLATE ENTERPRISE STANDARD) --}}
<div id="modalEditSatuan" class="modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="modalEditSatuanTitle">
    <div class="modal-dialog brg-modal-dialog" style="max-width: 480px;">
        <div class="brg-modal-header">
            <div class="brg-modal-title-wrap">
                <span class="brg-modal-icon">
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                    </svg>
                </span>
                <div>
                    <h2 id="modalEditSatuanTitle" class="brg-modal-title">Edit Data Satuan</h2>
                    <p class="brg-modal-subtitle">Perbarui kode atau nama satuan standar sistem.</p>
                </div>
            </div>
            <button type="button" class="brg-modal-close" onclick="closeModal('modalEditSatuan')" aria-label="Tutup modal">
                <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>
        <form id="formEditSatuan" method="POST" autocomplete="off" novalidate>
            @csrf
            @method('PUT')
            <div class="brg-modal-body">
                <div class="form-group">
                    <label for="edit_satuan_cd" class="form-label">Kode Satuan <span style="color:#dc2626;">*</span></label>
                    <input type="text" id="edit_satuan_cd" name="satuan_cd" class="form-control" style="text-transform: uppercase;" autocomplete="off" required>
                </div>
                <div class="form-group" style="margin-bottom: 0;">
                    <label for="edit_satuan_nm" class="form-label">Nama Satuan <span style="color:#dc2626;">*</span></label>
                    <input type="text" id="edit_satuan_nm" name="satuan_nm" class="form-control" autocomplete="off" required>
                </div>
            </div>
            <div class="brg-modal-footer">
                <button type="button" class="brg-btn-secondary" onclick="closeModal('modalEditSatuan')">Batal</button>
                <button type="submit" class="brg-btn-primary">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

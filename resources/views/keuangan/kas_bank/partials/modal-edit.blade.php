<div id="modalEditKasBank" class="kb-modal-overlay" role="dialog" aria-modal="true" aria-labelledby="modalEditTitle">
    <div class="kb-modal-dialog">
        <div class="kb-modal-header">
            <div class="kb-modal-title-wrap">
                <div class="kb-modal-icon-badge kb-badge-dark" aria-hidden="true">
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                    </svg>
                </div>
                <h2 id="modalEditTitle" class="kb-modal-title">Edit Rekening Kas &amp; Bank</h2>
            </div>
            <button type="button" class="kb-btn-close-modal" onclick="closeModal('modalEditKasBank')" aria-label="Tutup dialog">
                <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <form id="formEditKasBank" action="" method="POST">
            @csrf
            @method('PUT')
            <div class="kb-modal-body">
                <div class="kb-readonly-strip">
                    <div class="kb-readonly-cell">
                        <span class="kb-readonly-label">Kode Akun</span>
                        <span id="edit_kode_akun_display" class="kb-readonly-value font-mono">-</span>
                    </div>
                    <div class="kb-readonly-cell">
                        <span class="kb-readonly-label">Tipe Akun</span>
                        <span id="edit_tipe_akun_display" class="kb-readonly-value">-</span>
                    </div>
                    <div class="kb-readonly-cell">
                        <span class="kb-readonly-label">Saldo Berjalan</span>
                        <span id="edit_saldo_berjalan_display" class="kb-readonly-value font-mono">Rp 0</span>
                    </div>
                </div>

                <div class="kb-form-group">
                    <label for="edit_nama_akun" class="kb-form-label">
                        Nama Rekening <span class="kb-required" aria-hidden="true">*</span>
                    </label>
                    <input type="text"
                           name="nama_akun"
                           id="edit_nama_akun"
                           class="kb-form-control"
                           required
                           maxlength="150"
                           autocomplete="off">
                </div>

                <div class="kb-form-group">
                    <div class="kb-label-row">
                        <label for="edit_coa_search" class="kb-form-label">Akun COA Akuntansi</label>
                        <span id="edit_coa_status" class="kb-coa-tag">Opsional</span>
                    </div>
                    <div class="kb-coa-combobox" id="edit_coa_combobox">
                        <div class="kb-input-with-icon">
                            <span class="kb-input-prefix-icon" aria-hidden="true">
                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M11 19a8 8 0 100-16 8 8 0 000 16z"/>
                                </svg>
                            </span>
                            <input type="text"
                                   id="edit_coa_search"
                                   class="kb-form-control kb-combobox-input"
                                   placeholder="Cari kode atau nama akun COA..."
                                   autocomplete="off"
                                   role="combobox"
                                   aria-expanded="false"
                                   aria-controls="edit_coa_list"
                                   aria-autocomplete="list">
                            <button type="button"
                                    id="edit_coa_clear"
                                    class="kb-combobox-clear is-hidden"
                                    aria-label="Hapus pilihan akun COA">&times;</button>
                        </div>
                        <input type="hidden" name="coa_id" id="edit_coa_id" value="">
                        <div id="edit_coa_dropdown" class="kb-combobox-dropdown is-hidden">
                            <div id="edit_coa_list" class="kb-combobox-list" role="listbox" aria-label="Daftar akun COA"></div>
                        </div>
                    </div>
                    <div class="kb-form-hint">Perubahan akun COA langsung digunakan oleh jurnal otomatis BKM dan BKK berikutnya.</div>
                </div>

                <div id="edit_bank_section" class="kb-bank-section">
                    <div class="kb-form-grid kb-form-grid--2">
                        <div class="kb-form-group">
                            <label for="edit_bank_nama" class="kb-form-label">Nama Bank</label>
                            <input type="text"
                                   name="bank_nama"
                                   id="edit_bank_nama"
                                   class="kb-form-control"
                                   maxlength="100"
                                   autocomplete="off">
                        </div>
                        <div class="kb-form-group">
                            <label for="edit_nomor_rekening" class="kb-form-label">Nomor Rekening</label>
                            <input type="text"
                                   name="nomor_rekening"
                                   id="edit_nomor_rekening"
                                   class="kb-form-control font-mono"
                                   maxlength="100"
                                   autocomplete="off">
                        </div>
                    </div>

                    <div class="kb-form-grid kb-form-grid--2">
                        <div class="kb-form-group">
                            <label for="edit_atas_nama" class="kb-form-label">Atas Nama Rekening</label>
                            <input type="text"
                                   name="atas_nama"
                                   id="edit_atas_nama"
                                   class="kb-form-control"
                                   maxlength="150"
                                   autocomplete="off">
                        </div>
                        <div class="kb-form-group">
                            <label for="edit_cabang" class="kb-form-label">Kantor Cabang</label>
                            <input type="text"
                                   name="cabang"
                                   id="edit_cabang"
                                   class="kb-form-control"
                                   maxlength="100"
                                   autocomplete="off">
                        </div>
                    </div>
                </div>

                <div class="kb-form-group">
                    <label for="edit_keterangan" class="kb-form-label">Keterangan</label>
                    <textarea name="keterangan"
                              id="edit_keterangan"
                              class="kb-form-control"
                              rows="2"
                              maxlength="255"></textarea>
                </div>
            </div>

            <div class="kb-modal-footer">
                <button type="button" class="kb-btn-modal-cancel" onclick="closeModal('modalEditKasBank')">Batal</button>
                <button type="submit" class="kb-btn-modal-submit">Perbarui Rekening</button>
            </div>
        </form>
    </div>
</div>

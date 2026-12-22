<div id="modalPenyesuaianSaldo" class="kb-modal-overlay" role="dialog" aria-modal="true" aria-labelledby="modalPenyesuaianTitle">
    <div class="kb-modal-dialog">
        <div class="kb-modal-header">
            <div class="kb-modal-title-wrap">
                <div class="kb-modal-icon-badge kb-badge-dark" aria-hidden="true">
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                    </svg>
                </div>
                <h2 id="modalPenyesuaianTitle" class="kb-modal-title">Penyesuaian Saldo (Opname)</h2>
            </div>
            <button type="button" class="kb-btn-close-modal" onclick="closeModal('modalPenyesuaianSaldo')" aria-label="Tutup dialog">
                <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <form action="{{ route('keuangan.kas_bank.penyesuaian') }}" method="POST" id="formPenyesuaianSaldo">
            @csrf
            <input type="hidden" name="kas_bank_id" id="penyesuaian_kas_bank_id">
            <input type="hidden" id="penyesuaian_saldo_sistem">

            <div class="kb-modal-body">
                <div class="kb-summary-box">
                    <div class="kb-summary-label">Rekening yang Disesuaikan</div>
                    <div id="penyesuaian_nama_akun" class="kb-summary-title">-</div>
                    <div class="kb-summary-meta">
                        Saldo Sistem Saat Ini:
                        <strong id="penyesuaian_saldo_sistem_disp" class="font-mono">Rp 0</strong>
                    </div>
                </div>

                <div class="kb-form-grid kb-form-grid--2">
                    <div class="kb-form-group">
                        <label for="penyesuaian_saldo_fisik" class="kb-form-label">
                            Saldo Fisik / Bank Baru (Rp) <span class="kb-required" aria-hidden="true">*</span>
                        </label>
                        <input type="number"
                               step="any"
                               min="0"
                               name="saldo_fisik_baru"
                               id="penyesuaian_saldo_fisik"
                               class="kb-form-control font-mono"
                               placeholder="0"
                               required>
                    </div>
                    <div class="kb-form-group">
                        <label for="penyesuaian_tgl_mutasi" class="kb-form-label">
                            Tanggal Penyesuaian <span class="kb-required" aria-hidden="true">*</span>
                        </label>
                        <input type="date"
                               name="tgl_mutasi"
                               id="penyesuaian_tgl_mutasi"
                               class="kb-form-control"
                               value="{{ date('Y-m-d') }}"
                               required>
                    </div>
                </div>

                <div class="kb-calc-box">
                    <div class="kb-calc-row">
                        <span class="kb-calc-label">Selisih Mutasi Buku</span>
                        <span id="calc_selisih_saldo" class="kb-calc-val font-mono">Rp 0</span>
                    </div>
                    <div class="kb-calc-row">
                        <span class="kb-calc-label">Kategori Penyesuaian</span>
                        <span id="calc_status_selisih" class="kb-calc-status">-</span>
                    </div>
                </div>

                <div class="kb-form-group kb-form-group--spaced">
                    <label for="penyesuaian_keterangan" class="kb-form-label">
                        Alasan Penyesuaian <span class="kb-required" aria-hidden="true">*</span>
                    </label>
                    <input type="text"
                           name="keterangan"
                           id="penyesuaian_keterangan"
                           class="kb-form-control"
                           placeholder="Bunga bank bulanan, biaya administrasi, atau hasil opname kas"
                           required
                           maxlength="255"
                           autocomplete="off">
                </div>
            </div>

            <div class="kb-modal-footer">
                <button type="button" class="kb-btn-modal-cancel" onclick="closeModal('modalPenyesuaianSaldo')">Batal</button>
                <button type="submit" id="btnSubmitPenyesuaian" class="kb-btn-modal-submit" disabled>Simpan Penyesuaian</button>
            </div>
        </form>
    </div>
</div>

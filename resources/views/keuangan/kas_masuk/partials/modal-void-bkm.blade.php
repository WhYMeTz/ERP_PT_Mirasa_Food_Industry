<div id="modalVoidBkm" class="bkm-modal-backdrop" data-modal-backdrop="void">
    <div class="bkm-modal-dialog bkm-modal-dialog-danger" role="dialog" aria-modal="true" aria-labelledby="modalVoidBkmTitle">

        <div class="bkm-modal-header bkm-modal-header-rose">
            <div class="bkm-modal-header-main">
                <div class="bkm-modal-icon-badge bkm-icon-badge-rose" aria-hidden="true">
                    <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                </div>
                <div>
                    <h3 id="modalVoidBkmTitle" class="bkm-modal-title bkm-text-rose">
                        Batalkan Bukti Kas Masuk (Void)
                    </h3>
                    <p class="bkm-modal-desc bkm-text-rose-subtle">
                        Tindakan kritis &bull; Audit Trail Keuangan
                    </p>
                </div>
            </div>
            <button type="button" class="bkm-modal-close" onclick="closeModalVoidBkm()" aria-label="Tutup dialog pembatalan">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <form id="formVoidBkm" method="POST" action="">
            @csrf
            <div class="bkm-modal-body">
                <div class="bkm-info-card">
                    <div class="bkm-info-row">
                        <span class="bkm-info-label">No. Bukti Kas Masuk</span>
                        <strong id="voidBkmNo" class="bkm-info-value-mono">-</strong>
                    </div>
                    <div id="voidBkmKasBankRow" class="bkm-info-row is-hidden">
                        <span class="bkm-info-label">Rekening Kas / Bank</span>
                        <span id="voidBkmKasBank" class="bkm-info-value">-</span>
                    </div>
                    <div class="bkm-info-row">
                        <span class="bkm-info-label">Nominal Dikoreksi</span>
                        <strong id="voidBkmTotal" class="bkm-info-total bkm-text-rose tabular-nums">Rp 0</strong>
                    </div>
                </div>

                <div class="bkm-impact-notice">
                    <strong>Dampak pembatalan:</strong>
                    <ul>
                        <li>Saldo rekening kas atau bank terkait akan dikurangi kembali sebesar nominal voucher ini.</li>
                        <li>Mutasi kas pembalik dicatat otomatis dan Jurnal Umum GL terkait ikut dibatalkan.</li>
                    </ul>
                </div>

                <div class="bkm-form-field">
                    <label for="voidAlasan" class="bkm-field-label">
                        Alasan Pembatalan <span class="bkm-required-mark" aria-hidden="true">*</span>
                    </label>
                    <textarea name="alasan"
                              id="voidAlasan"
                              rows="3"
                              minlength="5"
                              maxlength="255"
                              class="bkm-textarea-control"
                              placeholder="Tuliskan alasan pembatalan (minimal 5 karakter), misalnya salah rekening tujuan..."
                              required></textarea>
                    <span class="bkm-field-help">
                        Minimal 5 karakter. Alasan tercatat permanen pada buku mutasi kas dan audit trail.
                    </span>
                </div>
            </div>

            <div class="bkm-modal-footer">
                <button type="button" class="btn-pill-outline" onclick="closeModalVoidBkm()">
                    Batal
                </button>
                <button type="submit" class="btn-bkm-danger">
                    Ya, Batalkan Voucher
                </button>
            </div>
        </form>
    </div>
</div>

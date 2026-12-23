<div id="modalVoidKasKeluar" class="bkk-modal-backdrop" data-modal-backdrop="void">
    <div class="bkk-modal-dialog bkk-modal-dialog-danger" role="dialog" aria-modal="true" aria-labelledby="modalVoidKasKeluarTitle">
        <div class="bkk-modal-header bkk-modal-header-rose">
            <div class="bkk-modal-header-main">
                <div class="bkk-modal-icon-badge bkk-icon-badge-rose" aria-hidden="true">
                    <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                </div>
                <div>
                    <h3 id="modalVoidKasKeluarTitle" class="bkk-modal-title bkk-text-rose">
                        Batalkan Pengeluaran Kas (VOID)
                    </h3>
                    <p class="bkk-modal-desc bkk-text-rose-subtle">
                        Tindakan kritis &bull; Audit Trail Keuangan
                    </p>
                </div>
            </div>
            <button type="button" class="bkk-modal-close" onclick="closeModalVoidKasKeluar()" aria-label="Tutup dialog pembatalan">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <form id="formVoidKasKeluar" method="POST" action="">
            @csrf
            <input type="hidden" name="redirect_to" value="{{ $redirectTo ?? 'index' }}">

            <div class="bkk-modal-body">
                <div class="bkk-info-card">
                    <div class="bkk-info-row">
                        <span class="bkk-info-label">No. Voucher BKK</span>
                        <strong id="voidBkkNoText" class="bkk-info-value-mono">-</strong>
                    </div>
                    <div class="bkk-info-row">
                        <span class="bkk-info-label">Rekening Kas / Bank</span>
                        <span id="voidBkkKasText" class="bkk-info-value">Kas/Bank</span>
                    </div>
                    <div class="bkk-info-row bkk-info-row-total">
                        <span class="bkk-info-label">Nominal Dikembalikan</span>
                        <strong id="voidBkkNominalText" class="bkk-info-total bkk-text-rose tabular-nums">Rp 0</strong>
                    </div>
                </div>

                <div class="bkk-impact-notice">
                    <strong>Dampak pembatalan:</strong>
                    <ul>
                        <li>Saldo akun kas atau bank terkait akan dikembalikan bertambah sebesar nominal transaksi ini.</li>
                        <li>Mutasi arus kas pembalik dicatat otomatis dan entri Jurnal Umum terkait ikut dibatalkan.</li>
                    </ul>
                </div>

                <div class="bkk-form-field">
                    <label for="alasanVoidKasKeluar" class="bkk-field-label">
                        Alasan Pembatalan <span class="bkk-required-mark" aria-hidden="true">*</span>
                    </label>
                    <textarea id="alasanVoidKasKeluar"
                              name="alasan_void"
                              rows="3"
                              minlength="5"
                              maxlength="255"
                              required
                              class="bkk-textarea-control"
                              placeholder="Tuliskan alasan pembatalan transaksi (minimal 5 karakter)..."></textarea>
                    <span class="bkk-field-help">
                        Minimal 5 karakter. Alasan tercatat permanen pada buku mutasi kas dan audit trail.
                    </span>
                </div>
            </div>

            <div class="bkk-modal-footer">
                <button type="button" class="btn-pill-outline" onclick="closeModalVoidKasKeluar()">
                    Batal
                </button>
                <button type="submit" class="btn-bkk-danger">
                    Ya, Batalkan Voucher (VOID)
                </button>
            </div>
        </form>
    </div>
</div>

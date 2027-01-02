<div id="modalKirimSupplier" class="kirim-supplier-backdrop" style="display: none;">
    <div class="kirim-supplier-card" role="dialog" aria-modal="true" aria-labelledby="modalKirimSupplierTitle">
        <div class="kirim-supplier-header">
            <div class="kirim-supplier-header-main">
                <div class="kirim-supplier-icon">
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                    </svg>
                </div>
                <div>
                    <h3 id="modalKirimSupplierTitle" class="kirim-supplier-title">Kirim PO ke Mitra Supplier</h3>
                    <p class="kirim-supplier-subtitle">Pengiriman dokumen Purchase Order resmi via Email</p>
                </div>
            </div>
            <button type="button" onclick="closeKirimSupplierModal()" class="kirim-supplier-close" aria-label="Tutup modal">
                <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <form id="formKirimSupplier" method="POST" action="" onsubmit="return submitKirimSupplier(event)">
            @csrf
            <div class="kirim-supplier-body">
                <div class="kirim-supplier-summary">
                    <div>
                        <span class="kirim-supplier-summary-label">Nomor PO</span>
                        <div id="modalSendPoNo" class="kirim-supplier-summary-po">-</div>
                    </div>
                    <div class="kirim-supplier-summary-right">
                        <span class="kirim-supplier-summary-label">Mitra Supplier</span>
                        <div id="modalSendSupplierNm" class="kirim-supplier-summary-supplier">-</div>
                    </div>
                </div>

                <div class="kirim-supplier-info-banner">
                    <div class="kirim-supplier-info-icon">
                        <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                    <div class="kirim-supplier-info-text">
                        <strong>Lampiran PDF Resmi:</strong> Sistem otomatis melampirkan dokumen PDF Purchase Order lengkap dengan stempel perusahaan dan tanda tangan resmi.
                    </div>
                </div>

                <div class="kirim-supplier-field">
                    <label for="modalSendSupplierEmail" class="kirim-supplier-label">
                        Email Supplier Tujuan <span class="kirim-supplier-required">*</span>
                    </label>
                    <input type="email"
                           id="modalSendSupplierEmail"
                           name="supplier_email"
                           required
                           class="kirim-supplier-input"
                           placeholder="contoh: sales@supplier.co.id">
                    <small class="kirim-supplier-hint">Alamat email utama mitra supplier yang menerima surat pesanan.</small>
                </div>

                <div class="kirim-supplier-field">
                    <label for="modalSendCcEmail" class="kirim-supplier-label">
                        Tembusan (CC) <span class="kirim-supplier-optional">(Opsional)</span>
                    </label>
                    <input type="text"
                           id="modalSendCcEmail"
                           name="cc_email"
                           class="kirim-supplier-input"
                           placeholder="contoh: purchasing@mirasa.co.id, finance@mirasa.co.id">
                    <small class="kirim-supplier-hint">Pisahkan dengan koma jika mengirim tembusan ke lebih dari satu email.</small>
                </div>

                <div class="kirim-supplier-field">
                    <label for="modalSendCustomNotes" class="kirim-supplier-label">
                        Pesan Tambahan <span class="kirim-supplier-optional">(Opsional)</span>
                    </label>
                    <textarea id="modalSendCustomNotes"
                              name="custom_notes"
                              rows="3"
                              class="kirim-supplier-textarea"
                              placeholder="Contoh: Mohon barang dikirim sebelum pukul 14:00 WIB dan bawa surat jalan resmi sesuai standar HACCP."></textarea>
                </div>

                <div id="sendSupplierAlertError" class="kirim-supplier-error" style="display: none;"></div>
            </div>

            <div class="kirim-supplier-footer">
                <a id="kirimPoPreviewPdfBtn" href="#" target="_blank" rel="noopener noreferrer" class="kirim-supplier-btn-preview">
                    <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                    </svg>
                    <span>Preview PDF</span>
                </a>
                <div class="kirim-supplier-footer-actions">
                    <button type="button" onclick="closeKirimSupplierModal()" class="kirim-supplier-btn-cancel">
                        Batal
                    </button>
                    <button type="submit" id="btnSubmitSendSupplier" class="kirim-supplier-btn-submit">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/>
                        </svg>
                        <span>Kirim Email Sekarang</span>
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

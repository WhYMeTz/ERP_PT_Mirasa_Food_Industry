{{-- Modal Dialog Konfirmasi Void Transfer Antar-Gudang --}}
<div id="modalVoidTransfer" class="transfer-modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="voidModalTitle">
    <div class="transfer-modal-dialog">
        <div class="transfer-modal-header transfer-modal-header-danger">
            <div class="transfer-modal-icon transfer-modal-icon-danger">
                <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                </svg>
            </div>
            <div>
                <h3 id="voidModalTitle" class="transfer-modal-title transfer-modal-title-danger">Konfirmasi Pembatalan (VOID)</h3>
                <p class="transfer-modal-subtitle transfer-modal-subtitle-danger">Tindakan ini akan mengembalikan mutasi stok barang</p>
            </div>
        </div>

        <form method="POST" id="formVoidTransfer">
            @csrf
            <div class="transfer-modal-body">
                <div class="transfer-modal-warning-box">
                    Perhatian: Seluruh stok barang pada dokumen <strong><span id="voidTransferNoDisplay">TRF-XXXX</span></strong> yang telah diterima di Gudang Tujuan akan ditarik kembali dan dikembalikan ke Gudang Asal.
                </div>

                <div class="transfer-modal-field">
                    <label for="voidAlasanInput" class="transfer-modal-label">
                        Alasan Pembatalan Operasional <span class="text-required">*</span>
                    </label>
                    <textarea name="alasan_void" id="voidAlasanInput" rows="3" required
                              class="transfer-modal-textarea"
                              placeholder="Contoh: Salah pilih batch barang, pembatalan jadwal kirim truk armada..."></textarea>
                </div>
            </div>

            <div class="transfer-modal-footer">
                <button type="button" onclick="closeVoidTransferModal()" class="btn-pill-outline">
                    Batal
                </button>
                <button type="submit" class="btn-pill-danger">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                    </svg>
                    <span>Ya, Batalkan (VOID)</span>
                </button>
            </div>
        </form>
    </div>
</div>

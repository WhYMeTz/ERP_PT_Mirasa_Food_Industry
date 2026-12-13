{{-- MODAL KONFIRMASI VOID / PEMBATALAN RETUR PEMBELIAN --}}
<div id="modalVoidRetur" class="modal-overlay rt-modal-overlay" style="display: none;">
    <div class="modal-container rt-modal-container">
        <div class="rt-modal-header rt-modal-header-danger">
            <div class="rt-modal-header-left">
                <div class="rt-modal-icon-danger">
                    <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                </div>
                <div>
                    <h3 class="rt-modal-title rt-modal-title-danger">Batalkan Dokumen Retur (Void)</h3>
                    <p class="rt-modal-subtitle-danger" id="modalVoidReturNoLabel">-</p>
                </div>
            </div>
            <button type="button" class="rt-modal-close" onclick="closeVoidReturModal()" aria-label="Tutup">&times;</button>
        </div>

        <form id="formVoidRetur" class="rt-modal-form" method="POST">
            @csrf
            <div class="rt-modal-body">
                <div class="rt-modal-alert-danger">
                    <strong>Dampak Operasional:</strong> Membatalkan dokumen retur ini akan mengembalikan stok fisik batch ke gudang serta membalik penyesuaian kuota PO (jika metode Replace). Dokumen yang sudah terhubung ke faktur hutang tidak dapat dibatalkan.
                </div>

                <div>
                    <label for="voidAlasanInput" class="rt-modal-label">
                        Alasan Pembatalan Dokumen <span class="rt-modal-required">*</span>
                    </label>
                    <textarea id="voidAlasanInput" name="alasan" rows="3" required placeholder="Tuliskan alasan pembatalan dokumen retur..." class="rt-modal-textarea"></textarea>
                </div>
            </div>

            <div class="rt-modal-footer">
                <button type="button" onclick="closeVoidReturModal()" class="btn btn-secondary rt-modal-btn-cancel">
                    Batal
                </button>
                <button type="submit" id="btnConfirmVoidRetur" class="btn btn-danger rt-modal-btn-danger">
                    Konfirmasi Void Retur
                </button>
            </div>
        </form>
    </div>
</div>

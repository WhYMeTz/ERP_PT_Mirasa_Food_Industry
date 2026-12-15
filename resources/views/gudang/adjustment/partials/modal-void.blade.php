{{-- Modal Konfirmasi Bahaya Pembatalan Dokumen Adjustment (Void) --}}
<div id="modalVoidAdjustment" class="adj-modal-backdrop">
    <div class="adj-modal-dialog is-danger">
        <div class="adj-modal-header is-danger">
            <div class="adj-modal-icon">
                <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                </svg>
            </div>
            <div>
                <h3 class="adj-modal-title">Konfirmasi Pembatalan (Void)</h3>
                <p class="adj-modal-subtitle">Dokumen: <span id="voidAdjNoLabel" class="adj-modal-docno">-</span></p>
            </div>
        </div>

        <form id="formVoidAdjustment" method="POST" action="">
            @csrf
            <div class="adj-modal-body">
                <p class="adj-modal-desc">
                    Apakah Anda yakin ingin membatalkan dokumen penyesuaian stok ini?
                    <strong class="adj-modal-warning">Seluruh kuantitas selisih yang pernah diposting akan dikembalikan (rollback) ke kartu stok gudang.</strong>
                </p>

                <div class="adj-modal-field">
                    <label for="alasan_batal" class="adj-modal-label">
                        Alasan Pembatalan <span class="adj-required">*</span>
                    </label>
                    <textarea name="alasan_batal" id="alasan_batal" rows="3" required
                              class="adj-modal-textarea"
                              placeholder="Masukkan alasan pembatalan (misal: Salah hitung timbangan fisik, salah input batch)"></textarea>
                </div>
            </div>

            <div class="adj-modal-footer">
                <button type="button" onclick="closeVoidModal()" class="adj-modal-btn-cancel">
                    Batal
                </button>
                <button type="submit" class="adj-modal-btn-danger">
                    Ya, Batalkan Dokumen
                </button>
            </div>
        </form>
    </div>
</div>

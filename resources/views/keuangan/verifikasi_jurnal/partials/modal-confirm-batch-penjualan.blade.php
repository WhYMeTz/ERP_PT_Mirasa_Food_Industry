{{-- Modal Konfirmasi Verifikasi Masal Faktur Penjualan --}}
<div id="modalConfirmBatchPenjualan" class="vj-modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="modalBatchPenjualanTitle">
    <div class="vj-modal-dialog vj-modal-sm">
        <div class="vj-modal-header">
            <div>
                <h3 id="modalBatchPenjualanTitle" class="vj-modal-title">Verifikasi &amp; Posting Masal Faktur Penjualan</h3>
                <p class="vj-modal-subtitle">Terbitkan Jurnal Umum untuk seluruh faktur penjualan terpilih sekaligus</p>
            </div>
            <button type="button" class="vj-modal-close" onclick="closeBatchConfirmModalPenjualan()" aria-label="Tutup modal">&times;</button>
        </div>

        <div class="vj-modal-body">
            <p class="vj-batch-confirm-desc">
                Anda akan memverifikasi <strong id="batchPenjualanCountText">0</strong> Faktur Penjualan dengan total nilai
                <strong id="batchPenjualanTotalText">Rp 0</strong> menjadi status <strong>POSTED</strong>.
            </p>

            <div class="vj-faktur-date-row vj-faktur-date-row-spaced">
                <label for="batchPenjualanTglJurnal" class="vj-filter-label">Tanggal Jurnal (Opsional, kosongkan untuk pakai tanggal masing-masing faktur)</label>
                <input type="date" id="batchPenjualanTglJurnal" class="vj-filter-input">
            </div>
        </div>

        <div class="vj-modal-footer">
            <button type="button" class="vj-btn vj-btn-secondary" onclick="closeBatchConfirmModalPenjualan()">Batal</button>
            <button type="button" id="btnSubmitBatchPenjualan" class="vj-btn vj-btn-primary" onclick="submitBatchVerificationPenjualan()">
                Posting Semua Terpilih
            </button>
        </div>
    </div>
</div>

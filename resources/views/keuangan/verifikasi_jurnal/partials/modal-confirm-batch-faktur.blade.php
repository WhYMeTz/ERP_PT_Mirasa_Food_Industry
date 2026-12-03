{{-- Modal Konfirmasi Verifikasi Masal Faktur Pembelian --}}
<div id="modalConfirmBatchFaktur" class="vj-modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="modalBatchFakturTitle">
    <div class="vj-modal-dialog" style="max-width: 500px;">
        <div class="vj-modal-header">
            <div>
                <h3 id="modalBatchFakturTitle" class="vj-modal-title">Verifikasi &amp; Posting Masal Faktur Pembelian</h3>
                <p class="vj-modal-subtitle">Terbitkan Jurnal Umum untuk seluruh faktur terpilih sekaligus</p>
            </div>
            <button type="button" class="vj-modal-close" onclick="closeBatchConfirmModalFaktur()" aria-label="Tutup modal">&times;</button>
        </div>

        <div class="vj-modal-body">
            <p class="vj-batch-confirm-desc">
                Anda akan memverifikasi <strong id="batchFakturCountText">0</strong> Faktur Pembelian dengan total nilai
                <strong id="batchFakturTotalText">Rp 0</strong> menjadi status <strong>POSTED</strong>.
            </p>

            <div class="vj-faktur-date-row" style="margin-top: 1rem;">
                <label for="batchFakturTglJurnal" class="vj-filter-label">Tanggal Jurnal (Opsional, kosongkan untuk pakai tanggal masing-masing faktur)</label>
                <input type="date" id="batchFakturTglJurnal" class="vj-filter-input">
            </div>
        </div>

        <div class="vj-modal-footer">
            <button type="button" class="vj-btn vj-btn-secondary" onclick="closeBatchConfirmModalFaktur()">Batal</button>
            <button type="button" id="btnSubmitBatchFaktur" class="vj-btn vj-btn-primary" onclick="submitBatchVerificationFaktur()">
                Posting Semua Terpilih
            </button>
        </div>
    </div>
</div>

<div id="modalRestoreInitial"
     class="restore-modal-overlay no-print"
     role="dialog"
     aria-modal="true"
     aria-labelledby="modalRestoreInitialTitle"
     aria-describedby="modalRestoreInitialDesc"
     hidden>
    <div class="restore-modal-dialog" role="document">
        <div class="restore-modal-header">
            <div class="restore-modal-header-main">
                <div class="restore-modal-icon" aria-hidden="true">
                    <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6"/>
                    </svg>
                </div>
                <div>
                    <h3 id="modalRestoreInitialTitle" class="restore-modal-title">Kembalikan ke Data Awal</h3>
                    <p id="modalRestoreInitialDesc" class="restore-modal-subtitle">
                        Pemulihan terpadu komponen biaya, HPP WIP, stok batch, dan jurnal umum ke kondisi awal
                    </p>
                </div>
            </div>
            <button type="button"
                    class="restore-modal-close"
                    data-restore-close
                    aria-label="Tutup dialog konfirmasi">
                <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <form id="formRestoreInitial" method="POST" action="">
            @csrf
            <input type="hidden" name="return_tab" id="restoreReturnTab" value="">

            <div class="restore-modal-body">
                <div class="restore-spk-summary">
                    <div class="restore-spk-summary-head">
                        <span class="restore-spk-label">Dokumen SPK Target</span>
                        <span id="restoreSpkMetaText" class="restore-spk-meta"></span>
                    </div>
                    <div id="restoreSpkNoText" class="restore-spk-no">-</div>

                    <div id="restoreComparisonWrap" class="restore-comparison-grid" hidden>
                        <div class="restore-comparison-item">
                            <span class="restore-comp-label">Total Biaya Produksi</span>
                            <div class="restore-comp-values">
                                <span id="restoreCurrentBiayaText" class="restore-comp-old">-</span>
                                <span class="restore-comp-arrow" aria-hidden="true">&rarr;</span>
                                <span id="restoreBaselineBiayaText" class="restore-comp-new">-</span>
                            </div>
                        </div>
                        <div class="restore-comparison-item">
                            <span class="restore-comp-label">HPP WIP per Kg</span>
                            <div class="restore-comp-values">
                                <span id="restoreCurrentHppText" class="restore-comp-old">-</span>
                                <span class="restore-comp-arrow" aria-hidden="true">&rarr;</span>
                                <span id="restoreBaselineHppText" class="restore-comp-new">-</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="restore-impact-box">
                    <div class="restore-impact-title">Dampak Pemulihan Data:</div>
                    <ul class="restore-impact-list">
                        <li>Nilai Gas CNG, utilitas, dan komponen biaya yang pernah disesuaikan dikembalikan ke nilai awal sebelum penyesuaian.</li>
                        <li>Total biaya produksi, HPP WIP per kg, rincian output WIP, dan valuasi stok batch gudang dihitung ulang ke nominal awal.</li>
                        <li>Jurnal Umum HPP WIP harian disinkronkan ulang (jurnal lama dibatalkan dan jurnal nominal awal diterbitkan kembali di Riwayat Revisi Jurnal).</li>
                        <li>Seluruh log riwayat penyesuaian sebelumnya tetap tersimpan, dan pemulihan ini dicatat sebagai berita acara baru.</li>
                    </ul>
                </div>

                <div class="restore-field-group">
                    <label for="restoreInitialReason" class="restore-field-label">
                        <span>Alasan Pemulihan</span>
                        <span class="restore-field-optional">(Opsional)</span>
                    </label>
                    <textarea id="restoreInitialReason"
                              name="alasan_txt"
                              rows="3"
                              maxlength="500"
                              class="restore-textarea"
                              placeholder="Contoh: Revisi faktur gas vendor dibatalkan, nominal dikembalikan ke pencatatan awal"></textarea>
                </div>
            </div>

            <div class="restore-modal-footer">
                <button type="button" class="btn-restore-cancel" data-restore-close>
                    Batal
                </button>
                <button type="submit" id="btnConfirmRestoreInitial" class="btn-restore-confirm">
                    <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6"/>
                    </svg>
                    <span class="btn-restore-confirm-label">Konfirmasi Kembalikan ke Data Awal</span>
                </button>
            </div>
        </form>
    </div>
</div>

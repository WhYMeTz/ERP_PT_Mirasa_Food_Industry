{{-- Modal Konfirmasi Penerimaan Barang Transfer (IN_TRANSIT -> COMPLETED) --}}
<div id="modalReceiveTransfer" class="transfer-modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="receiveModalTitle">
    <div class="transfer-modal-dialog transfer-modal-dialog-lg">
        <div class="transfer-modal-header">
            <div class="transfer-modal-icon">
                <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                </svg>
            </div>
            <div>
                <h3 id="receiveModalTitle" class="transfer-modal-title">Konfirmasi Terima Barang Transfer</h3>
                <p class="transfer-modal-subtitle">Dokumen: <span id="receiveTransferNoLabel" class="transfer-modal-doc-no">-</span></p>
            </div>
        </div>

        <form id="formReceiveTransfer" method="POST" action="">
            @csrf
            <div class="transfer-modal-body">
                <p class="transfer-modal-desc">
                    Konfirmasi ini menandakan barang fisik telah tiba di gudang tujuan dan akan langsung ditambahkan ke stok batch gudang tujuan. Sesuaikan Qty Terima bila terdapat selisih atau susut di jalan.
                </p>

                <div id="receiveItemsSection" class="receive-items-section">
                    <div class="receive-items-table-wrap">
                        <table class="receive-items-table">
                            <thead>
                                <tr>
                                    <th>Barang &amp; Batch</th>
                                    <th class="cell-right">Qty Kirim</th>
                                    <th class="cell-right">Qty Terima</th>
                                    <th class="cell-right">Selisih/Susut</th>
                                </tr>
                            </thead>
                            <tbody id="receiveItemsBody"></tbody>
                        </table>
                    </div>
                </div>

                <div class="transfer-modal-field">
                    <label for="receive_notes" class="transfer-modal-label">Catatan Penerimaan (Opsional)</label>
                    <textarea name="receive_notes" id="receive_notes" rows="3"
                              class="transfer-modal-textarea"
                              placeholder="Kondisi barang saat diterima, nomor segel, dll."></textarea>
                </div>
            </div>

            <div class="transfer-modal-footer">
                <button type="button" onclick="closeReceiveTransferModal()" class="btn-pill-outline">
                    Batal
                </button>
                <button type="submit" class="btn-pill-dark">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                    </svg>
                    <span>Konfirmasi Terima Barang</span>
                </button>
            </div>
        </form>
    </div>
</div>

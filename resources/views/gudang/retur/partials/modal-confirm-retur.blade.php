{{-- MODAL KONFIRMASI PENERBITAN DOKUMEN RETUR PEMBELIAN --}}
<div id="modalConfirmRetur" class="modal-overlay rt-modal-overlay" style="display: none;">
    <div class="modal-container rt-modal-container">
        <div class="rt-modal-header">
            <div class="rt-modal-header-left">
                <div class="rt-modal-icon-dark">
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
                <div>
                    <h3 class="rt-modal-title">Konfirmasi Penerbitan Retur</h3>
                    <p class="rt-modal-subtitle-text">Periksa ringkasan sebelum stok batch dipotong.</p>
                </div>
            </div>
            <button type="button" class="rt-modal-close" onclick="closeConfirmReturModal()" aria-label="Tutup">&times;</button>
        </div>

        <div class="rt-modal-body">
            <div class="rt-confirm-summary">
                <div class="rt-confirm-summary-row">
                    <span class="rt-confirm-label">Mitra Supplier</span>
                    <strong id="confirmSupplierName" class="rt-confirm-value">-</strong>
                </div>
                <div class="rt-confirm-summary-row">
                    <span class="rt-confirm-label">Tindakan Retur</span>
                    <strong id="confirmTindakanLabel" class="rt-confirm-value">-</strong>
                </div>
                <div class="rt-confirm-summary-row">
                    <span class="rt-confirm-label">Jumlah Baris Item</span>
                    <strong id="confirmItemCount" class="rt-confirm-value-mono">0 Item</strong>
                </div>
                <div class="rt-confirm-summary-row">
                    <span class="rt-confirm-label">DPP Retur</span>
                    <strong id="confirmDppNominal" class="rt-confirm-value-mono">Rp 0</strong>
                </div>
                <div id="confirmPpnRow" class="rt-confirm-summary-row" style="display: none;">
                    <span id="confirmPpnLabel" class="rt-confirm-label">PPN (+)</span>
                    <strong id="confirmPpnNominal" class="rt-confirm-value-mono">Rp 0</strong>
                </div>
                <div id="confirmPphRow" class="rt-confirm-summary-row" style="display: none;">
                    <span id="confirmPphLabel" class="rt-confirm-label">PPh (-)</span>
                    <strong id="confirmPphNominal" class="rt-confirm-value-danger">- Rp 0</strong>
                </div>
                <div class="rt-confirm-summary-row-total">
                    <span class="rt-confirm-label-strong">Total Nilai Retur</span>
                    <strong id="confirmTotalNominal" class="rt-confirm-value-total">Rp 0</strong>
                </div>
            </div>

            <div class="rt-confirm-note">
                Stok fisik pada batch terpilih akan langsung dikurangi dan kartu mutasi stok akan diterbitkan secara atomik.
            </div>
        </div>

        <div class="rt-modal-footer">
            <button type="button" onclick="closeConfirmReturModal()" class="btn btn-secondary rt-modal-btn-cancel">
                Periksa Kembali
            </button>
            <button type="button" id="btnConfirmSubmitRetur" onclick="confirmAndSubmitRetur()" class="btn btn-primary rt-modal-btn-primary">
                Ya, Terbitkan Retur
            </button>
        </div>
    </div>
</div>

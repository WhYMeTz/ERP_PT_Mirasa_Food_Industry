{{-- MODAL KONFIRMASI SELISIH KUANTITAS PO (OVER PO & PENERIMAAN PARSIAL) --}}
<div id="modalConfirmPoDiscrepancyTerima" class="mcpm-overlay no-print">
    <div class="mcpm-card" role="dialog" aria-modal="true" aria-labelledby="poDiscrepancyModalTitle" style="max-width: 580px;">
        <div class="mcpm-header">
            <div class="mcpm-header-left">
                <div id="poDiscrepancyIconWrap" class="mcpm-header-icon">
                    <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                </div>
                <div>
                    <strong id="poDiscrepancyModalTitle" class="mcpm-title">Konfirmasi Penyesuaian Kuantitas PO</strong>
                    <span id="poDiscrepancyModalSubtitle" class="mcpm-subtitle">Terdeteksi selisih kuantitas penerimaan fisik terhadap pesanan Purchase Order</span>
                </div>
            </div>
            <button type="button" class="mcpm-close-btn" onclick="closeConfirmPoDiscrepancyModal()" aria-label="Tutup" title="Tutup">
                <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <div class="mcpm-body">
            <p id="poDiscrepancyIntroText" class="mcpm-question" style="margin-top: 0;">
                Terdapat komoditas yang kuantitas terimanya berbeda dari kuota pesanan Purchase Order:
            </p>

            <div class="mcpm-table-wrap">
                <table class="mcpm-table">
                    <thead>
                        <tr>
                            <th>Nama Barang</th>
                            <th style="text-align: right;">Pesanan PO</th>
                            <th style="text-align: right;">Diterima (Netto)</th>
                            <th style="text-align: right;">Status Selisih</th>
                        </tr>
                    </thead>
                    <tbody id="poDiscrepancyItemsListBody">
                        {{-- Diisi secara dinamis oleh JS --}}
                    </tbody>
                </table>
            </div>

            <div class="mcpm-alert-box">
                <div class="mcpm-alert-heading">
                    <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <span>Dampak Operasional &amp; Stok</span>
                </div>
                <p class="mcpm-alert-text">
                    Seluruh kuantitas fisik yang disimpan akan langsung dicatat 100% akurat ke kartu stok gudang (FIFO). Dokumen ini akan diberi penanda status penerimaan (<em>Over-Delivery</em> atau <em>Parsial</em>) sebagai dasar rekonsiliasi faktur tagihan bersama Departemen Keuangan.
                </p>
            </div>

            <div class="mcpm-footer">
                <button type="button" onclick="closeConfirmPoDiscrepancyModal()" class="mcpm-btn-cancel">
                    Periksa Kembali
                </button>
                <button type="button" onclick="proceedSubmitPoDiscrepancy()" class="mcpm-btn-confirm" id="btnProceedPoDiscrepancy">
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                    </svg>
                    <span>Lanjutkan Simpan Perubahan</span>
                </button>
            </div>
        </div>
    </div>
</div>

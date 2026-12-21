{{-- MODAL KONFIRMASI PENERIMAAN OVER PO (KUANTITAS MELEBIHI SISA PESANAN PO) --}}
<div id="modalConfirmOverPoTerima" class="mcpm-overlay no-print">
    <div class="mcpm-card" role="dialog" aria-modal="true" aria-labelledby="overPoModalTitle" style="max-width: 560px;">
        <div class="mcpm-header">
            <div class="mcpm-header-left">
                <div class="mcpm-header-icon">
                    <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                </div>
                <div>
                    <strong id="overPoModalTitle" class="mcpm-title">Konfirmasi Penerimaan Over PO</strong>
                    <span class="mcpm-subtitle">Kuantitas fisik melebihi sisa pesanan Purchase Order</span>
                </div>
            </div>
            <button type="button" class="mcpm-close-btn" onclick="closeConfirmOverPoModal()" aria-label="Tutup">
                <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <div class="mcpm-body">
            <p class="mcpm-question" style="margin-top: 0;">
                Terdapat barang yang kuantitas terimanya melebihi sisa kuota pesanan Purchase Order:
            </p>

            <div class="mcpm-table-wrap">
                <table class="mcpm-table">
                    <thead>
                        <tr>
                            <th>Nama Barang</th>
                            <th style="text-align: right;">Sisa PO</th>
                            <th style="text-align: right;">Diterima</th>
                            <th style="text-align: right;">Selisih Lebih</th>
                        </tr>
                    </thead>
                    <tbody id="overPoItemsListBody">
                        {{-- Diisi secara dinamis oleh JS --}}
                    </tbody>
                </table>
            </div>

            <div class="mcpm-alert-box">
                <div class="mcpm-alert-heading">
                    <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <span>Catatan Sistem</span>
                </div>
                <p class="mcpm-alert-text">
                    Seluruh stok fisik yang diinput akan tetap dicatat 100% akurat ke kartu stok gudang. Dokumen penerimaan ini akan diberi penanda <em>Over-Delivery</em> untuk rekonsiliasi faktur tagihan bersama bagian Keuangan &amp; Purchasing.
                </p>
            </div>

            <div class="mcpm-footer">
                <button type="button" onclick="closeConfirmOverPoModal()" class="mcpm-btn-cancel">
                    Periksa Kembali
                </button>
                <button type="button" onclick="proceedSubmitOverPo()" class="mcpm-btn-confirm">
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                    </svg>
                    <span>Lanjutkan Terima Over PO</span>
                </button>
            </div>
        </div>
    </div>
</div>

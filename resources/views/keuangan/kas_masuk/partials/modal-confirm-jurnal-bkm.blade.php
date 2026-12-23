{{-- Modal Preview & Konfirmasi Jurnal Umum BKM --}}
<div id="modalConfirmJurnalBkm" class="bkm-modal-overlay" role="dialog" aria-modal="true" aria-labelledby="modalConfirmJurnalBkmTitle">
    <div class="bkm-modal-card">
        <div class="bkm-modal-header">
            <div class="bkm-modal-header-left">
                <div class="bkm-modal-header-icon" aria-hidden="true">
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                </div>
                <div>
                    <h3 id="modalConfirmJurnalBkmTitle" class="bkm-modal-title">Konfirmasi Simpan &amp; Preview Jurnal BKM</h3>
                    <p class="bkm-modal-subtitle">Periksa ringkasan Bukti Kas Masuk dan entri jurnal otomatis sebelum menyimpan transaksi.</p>
                </div>
            </div>
            <button type="button" id="btnCloseModalJurnalBkm" class="bkm-modal-close" aria-label="Tutup">
                <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <div class="bkm-modal-body">
            <div class="bkm-modal-summary">
                <div class="bkm-modal-summary-item">
                    <span class="bkm-modal-summary-label">No. BKM</span>
                    <span class="bkm-modal-summary-value bkm-modal-code-badge" id="modalBkmNo">-</span>
                </div>
                <div class="bkm-modal-summary-item">
                    <span class="bkm-modal-summary-label">Tanggal Terima</span>
                    <span class="bkm-modal-summary-value" id="modalBkmTanggal">-</span>
                </div>
                <div class="bkm-modal-summary-item">
                    <span class="bkm-modal-summary-label">Metode</span>
                    <span class="bkm-modal-summary-value" id="modalBkmMetode">-</span>
                </div>
                <div class="bkm-modal-summary-item">
                    <span class="bkm-modal-summary-label">Rekening Kas / Bank Tujuan</span>
                    <span class="bkm-modal-summary-value" id="modalBkmKasBank">-</span>
                </div>
                <div class="bkm-modal-summary-item">
                    <span class="bkm-modal-summary-label">Diterima Dari / Penyetor</span>
                    <span class="bkm-modal-summary-value" id="modalBkmPenyetor">-</span>
                </div>
                <div class="bkm-modal-summary-item">
                    <span class="bkm-modal-summary-label">Kategori Penerimaan</span>
                    <span class="bkm-modal-summary-value" id="modalBkmKategori">-</span>
                </div>
                <div class="bkm-modal-summary-item bkm-modal-summary-total">
                    <span class="bkm-modal-summary-label">Total Nominal</span>
                    <span class="bkm-modal-summary-value bkm-modal-total-val" id="modalBkmTotalNominal">Rp 0</span>
                </div>
            </div>

            <div class="bkm-modal-section">
                <div class="bkm-modal-section-label">Preview Jurnal Umum Otomatis</div>
                <div class="bkm-modal-table-wrap">
                    <table class="bkm-modal-table">
                        <thead>
                            <tr>
                                <th>Posisi</th>
                                <th>Kode Akun</th>
                                <th>Nama Akun</th>
                                <th>Keterangan Jurnal</th>
                                <th class="text-right">Debet</th>
                                <th class="text-right">Kredit</th>
                            </tr>
                        </thead>
                        <tbody id="modalBkmJurnalBody"></tbody>
                        <tfoot>
                            <tr>
                                <td colspan="4">
                                    <div class="bkm-modal-tfoot-label">
                                        <span>Total Jurnal</span>
                                        <span id="modalBkmBalanceBadge" class="bkm-modal-badge-balanced">BALANCED</span>
                                    </div>
                                </td>
                                <td class="text-right bkm-modal-mono" id="modalBkmTotalDebet">Rp 0</td>
                                <td class="text-right bkm-modal-mono" id="modalBkmTotalKredit">Rp 0</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>

        <div class="bkm-modal-footer">
            <button type="button" id="btnCancelModalJurnalBkm" class="bkm-modal-btn-secondary">
                Periksa Lagi
            </button>
            <button type="button" id="btnConfirmModalJurnalBkm" class="bkm-modal-btn-primary">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                </svg>
                <span>Ya, Simpan &amp; Terbitkan Jurnal</span>
            </button>
        </div>
    </div>
</div>

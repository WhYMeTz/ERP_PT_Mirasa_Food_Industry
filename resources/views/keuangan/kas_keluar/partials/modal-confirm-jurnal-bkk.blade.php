{{-- Modal Preview & Konfirmasi Jurnal Umum BKK --}}
<div id="modalConfirmJurnalBkk" class="bkk-modal-overlay" role="dialog" aria-modal="true" aria-labelledby="modalConfirmJurnalBkkTitle">
    <div class="bkk-modal-card">
        <div class="bkk-modal-header">
            <div class="bkk-modal-header-left">
                <div class="bkk-modal-header-icon" aria-hidden="true">
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                </div>
                <div>
                    <h3 id="modalConfirmJurnalBkkTitle" class="bkk-modal-title">Konfirmasi Simpan &amp; Preview Jurnal BKK</h3>
                    <p class="bkk-modal-subtitle">Periksa ringkasan Bukti Kas Keluar dan entri jurnal otomatis sebelum menyimpan transaksi.</p>
                </div>
            </div>
            <button type="button" id="btnCloseModalJurnalBkk" class="bkk-modal-close" aria-label="Tutup">
                <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <div class="bkk-modal-body">
            <div class="bkk-modal-summary">
                <div class="bkk-modal-summary-item">
                    <span class="bkk-modal-summary-label">No. BKK</span>
                    <span class="bkk-modal-summary-value bkk-modal-code-badge" id="modalBkkNo">-</span>
                </div>
                <div class="bkk-modal-summary-item">
                    <span class="bkk-modal-summary-label">Tanggal Keluar</span>
                    <span class="bkk-modal-summary-value" id="modalBkkTanggal">-</span>
                </div>
                <div class="bkk-modal-summary-item">
                    <span class="bkk-modal-summary-label">Metode</span>
                    <span class="bkk-modal-summary-value" id="modalBkkMetode">-</span>
                </div>
                <div class="bkk-modal-summary-item">
                    <span class="bkk-modal-summary-label">Sumber Kas / Bank</span>
                    <span class="bkk-modal-summary-value" id="modalBkkKasBank">-</span>
                </div>
                <div class="bkk-modal-summary-item">
                    <span class="bkk-modal-summary-label">Dibayarkan / Diserahkan</span>
                    <span class="bkk-modal-summary-value" id="modalBkkPenerima">-</span>
                </div>
                <div class="bkk-modal-summary-item">
                    <span class="bkk-modal-summary-label">Kategori Pengeluaran</span>
                    <span class="bkk-modal-summary-value" id="modalBkkKategori">-</span>
                </div>
                <div class="bkk-modal-summary-item bkk-modal-summary-total">
                    <span class="bkk-modal-summary-label">Total Nominal</span>
                    <span class="bkk-modal-summary-value bkk-modal-total-val" id="modalBkkTotalNominal">Rp 0</span>
                </div>
            </div>

            <div id="modalBkkSaldoWarn" class="bkk-modal-warn-banner is-hidden" role="alert">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                </svg>
                <span id="modalBkkSaldoWarnText"></span>
            </div>

            <div class="bkk-modal-section">
                <div class="bkk-modal-section-label">Preview Jurnal Umum Otomatis</div>
                <div class="bkk-modal-table-wrap">
                    <table class="bkk-modal-table">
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
                        <tbody id="modalBkkJurnalBody"></tbody>
                        <tfoot>
                            <tr>
                                <td colspan="4">
                                    <div class="bkk-modal-tfoot-label">
                                        <span>Total Jurnal</span>
                                        <span id="modalBkkBalanceBadge" class="bkk-modal-badge-balanced">BALANCED</span>
                                    </div>
                                </td>
                                <td class="text-right bkk-modal-mono" id="modalBkkTotalDebet">Rp 0</td>
                                <td class="text-right bkk-modal-mono" id="modalBkkTotalKredit">Rp 0</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>

        <div class="bkk-modal-footer">
            <button type="button" id="btnCancelModalJurnalBkk" class="bkk-modal-btn-secondary">
                Periksa Lagi
            </button>
            <button type="button" id="btnConfirmModalJurnalBkk" class="bkk-modal-btn-primary">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                </svg>
                <span>Ya, Simpan &amp; Terbitkan Jurnal</span>
            </button>
        </div>
    </div>
</div>

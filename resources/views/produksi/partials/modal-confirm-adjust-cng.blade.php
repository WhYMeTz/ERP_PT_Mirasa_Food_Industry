{{-- MODAL KONFIRMASI PENYESUAIAN GAS CNG HARIAN (STANDAR .mcpm-*) --}}
<div id="modalConfirmAdjustCng" class="mcpm-overlay" onclick="if(event.target === this) closeModalConfirmAdjustCng()">
    <div class="mcpm-card" role="dialog" aria-modal="true" aria-labelledby="mcacTitle">

        <div class="mcpm-header">
            <div class="mcpm-header-left">
                <div class="mcpm-header-icon">
                    <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 18.657A8 8 0 016.343 7.343S7 9 9 10c0-2 .5-5 2.986-7C14 5 16.09 5.777 17.656 7.343A7.975 7.975 0 0120 13a7.975 7.975 0 01-2.343 5.657z"/>
                    </svg>
                </div>
                <div>
                    <h3 id="mcacTitle" class="mcpm-title">Konfirmasi Penyesuaian Gas CNG Harian</h3>
                    <p class="mcpm-subtitle">Perubahan kuantitas &amp; biaya gas akan disimpan ke HPP dan log audit trail</p>
                </div>
            </div>
            <button type="button" class="mcpm-close-btn" onclick="closeModalConfirmAdjustCng()" aria-label="Tutup">
                <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <div class="mcpm-body">
            <div class="mcpm-summary">
                <div class="mcpm-summary-row">
                    <span class="mcpm-summary-label">Periode Penyesuaian</span>
                    <strong class="mcpm-summary-value">{{ $monthsList[$month] ?? $month }} {{ $year }}</strong>
                </div>
                <div class="mcpm-summary-row">
                    <span class="mcpm-summary-label">Hari Kerja Diubah</span>
                    <strong id="modalDaysCount" class="mcpm-summary-value is-mono">0 Hari</strong>
                </div>
                <div class="mcpm-summary-row">
                    <span class="mcpm-summary-label">Net Selisih MMBTU</span>
                    <strong id="modalDeltaMmbtu" class="mcpm-summary-value is-mono">0.00 MMBTU</strong>
                </div>
                <div class="mcpm-summary-row">
                    <span class="mcpm-summary-label">Net Selisih Biaya Rupiah</span>
                    <strong id="modalDeltaBiaya" class="mcpm-summary-value is-mono">Rp 0</strong>
                </div>
            </div>

            <div class="mcpm-alert-box">
                <div class="mcpm-alert-heading">
                    <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <span>Kalkulasi Kurs JISDOR Per Tanggal</span>
                </div>
                <div>
                    Seluruh lembar produksi harian yang diubah akan dikalkulasi ulang menggunakan Kurs JISDOR tanggal masing-masing.
                </div>
            </div>

            <div class="mcpm-field-group">
                <label for="modal_alasan_txt" class="mcpm-field-label">
                    Alasan / Dasar Dokumen Penyesuaian
                </label>
                <input type="text"
                       id="modal_alasan_txt"
                       class="mcpm-input"
                       value="Rekonsiliasi &amp; balancing pemakaian gas CNG periode {{ $monthsList[$month] ?? $month }} {{ $year }}"
                       oninput="document.getElementById('input_hidden_alasan').value = this.value">
                <small class="mcpm-field-hint">
                    Catatan ini akan tersimpan permanen pada dokumen Berita Acara &amp; Riwayat Audit HPP.
                </small>
            </div>

            <div class="mcpm-footer">
                <button type="button" onclick="closeModalConfirmAdjustCng()" class="mcpm-btn-cancel">
                    Batal
                </button>
                <button type="button" id="btnModalSaveConfirm" onclick="submitFormDailyCng()" class="mcpm-btn-confirm">
                    <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                    </svg>
                    <span>Ya, Simpan &amp; Terapkan ke HPP</span>
                </button>
            </div>
        </div>
    </div>
</div>

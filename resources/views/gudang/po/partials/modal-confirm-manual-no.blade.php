{{-- MODAL KONFIRMASI NOMOR URUT PO DIUBAH MANUAL --}}
<div id="modalConfirmManualPoNo" class="mcpm-overlay no-print">
    <div class="mcpm-card" role="dialog" aria-modal="true" aria-labelledby="mcmnTitle">

        <div class="mcpm-header">
            <div class="mcpm-header-left">
                <div class="mcpm-header-icon">
                    <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                </div>
                <div>
                    <strong id="mcmnTitle" class="mcpm-title">Peringatan: Nomor Urut PO Telah Diubah Manual</strong>
                    <span id="mcmnSubtitle" class="mcpm-subtitle">Nomor urut berbeda dari rekomendasi otomatis sistem</span>
                </div>
            </div>
            <button type="button" class="mcpm-close-btn" onclick="closeManualPoNoModal()" aria-label="Tutup">
                <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <div class="mcpm-body">

            <div class="mcpm-summary">
                <div class="mcpm-summary-row">
                    <span class="mcpm-summary-label">Nomor PO Diinput</span>
                    <strong id="mcmnPoNo" class="mcpm-badge-po">-</strong>
                </div>
                <div class="mcpm-summary-row">
                    <span class="mcpm-summary-label">Tanggal PO</span>
                    <strong id="mcmnPoTgl" class="mcpm-summary-value">-</strong>
                </div>
                <div class="mcpm-summary-row">
                    <span class="mcpm-summary-label">Periode Aktif Saat Ini</span>
                    <strong class="mcpm-summary-value">{{ \Carbon\Carbon::now()->translatedFormat('F Y') }}</strong>
                </div>
            </div>

            <div class="mcpm-alert-box">
                <div class="mcpm-alert-heading">
                    <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <span>Perhatian Operasional Gudang</span>
                </div>
                <div id="mcmnAlertContent"></div>
            </div>

            <p id="mcmnQuestion" class="mcpm-question">
                Apakah Anda yakin data Purchase Order sudah benar dan ingin tetap melanjutkan penyimpanan dokumen PO ini?
            </p>

            <div class="mcpm-footer">
                <button type="button" onclick="closeManualPoNoModal()" class="mcpm-btn-cancel">
                    Periksa Kembali
                </button>
                <button type="button" id="btnUseSuggestedManualPoNo" class="mcpm-btn-secondary" style="display: none;">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                    </svg>
                    <span id="btnUseSuggestedManualPoNoLabel">Pakai Nomor Sistem &amp; Simpan</span>
                </button>
                <button type="button" id="btnConfirmSubmitManualPoNo" class="mcpm-btn-confirm">
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                    </svg>
                    <span>Ya, Lanjutkan Simpan</span>
                </button>
            </div>
        </div>
    </div>
</div>

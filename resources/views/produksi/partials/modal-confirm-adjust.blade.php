{{-- MODAL KONFIRMASI PENERAPAN PENYESUAIAN UTILITAS (STANDAR .mcpm-*) --}}
<div id="modalConfirmAdjust" class="mcpm-overlay" onclick="if(event.target === this) closeModalConfirmAdjust()">
    <div class="mcpm-card" role="dialog" aria-modal="true" aria-labelledby="mcaTitle">
        <div class="mcpm-header">
            <div class="mcpm-header-left">
                <div class="mcpm-header-icon">
                    <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
                <div>
                    <h3 id="mcaTitle" class="mcpm-title">Konfirmasi Penyesuaian Faktur Gas CNG</h3>
                    <p class="mcpm-subtitle">Periode: {{ $monthsList[$month] ?? '' }} {{ $year }}</p>
                </div>
            </div>
            <button type="button" class="mcpm-close-btn" onclick="closeModalConfirmAdjust()" aria-label="Tutup">
                <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <div class="mcpm-body">
            <div class="mcpm-summary">
                <div class="mcpm-summary-row">
                    <span class="mcpm-summary-label">Periode Kalender</span>
                    <strong class="mcpm-summary-value">{{ $monthsList[$month] ?? '' }} {{ $year }}</strong>
                </div>
                <div class="mcpm-summary-row">
                    <span class="mcpm-summary-label">Jumlah Hari Kerja</span>
                    <strong class="mcpm-summary-value">{{ $prodDays->count() }} Hari ({{ $modalCount }} Dokumen)</strong>
                </div>
                <div class="mcpm-summary-row">
                    <span class="mcpm-summary-label">Total Pemakaian Fisik Gas</span>
                    <strong class="mcpm-summary-value is-mono">{{ number_format($modalTot['cng_mmbtu'], 2, ',', '.') }} MMBTU</strong>
                </div>
                <div class="mcpm-summary-row">
                    <span class="mcpm-summary-label">Total Faktur Gas Baru</span>
                    <strong id="confirmSummaryGas" class="mcpm-summary-value is-mono">-</strong>
                </div>
                <div class="mcpm-summary-row">
                    <span class="mcpm-summary-label">Tarif Efektif per MMBTU</span>
                    <strong id="confirmSummaryRate" class="mcpm-summary-value is-mono">-</strong>
                </div>
            </div>

            <div class="mcpm-alert-box">
                <div class="mcpm-alert-heading">
                    <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <span>Dampak Operasional</span>
                </div>
                <div>
                    Beban gas dan kalkulasi HPP per kilogram pada setiap lembar catatan produksi di bulan ini akan otomatis diselaraskan secara permanen (Actual Costing).
                </div>
            </div>

            <p class="mcpm-question">
                Apakah Anda yakin ingin menerapkan rekonsiliasi total tagihan faktur gas ini ke seluruh lembar produksi harian?
            </p>

            <div class="mcpm-footer">
                <button type="button" onclick="closeModalConfirmAdjust()" class="mcpm-btn-cancel">
                    Batal
                </button>
                <button type="button" onclick="submitAdjustmentForm()" class="mcpm-btn-confirm">
                    <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                    </svg>
                    <span>Ya, Terapkan Penyesuaian</span>
                </button>
            </div>
        </div>
    </div>
</div>

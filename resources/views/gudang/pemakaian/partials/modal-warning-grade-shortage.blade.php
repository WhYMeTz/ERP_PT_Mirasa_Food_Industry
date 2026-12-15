{{-- MODAL PERINGATAN STOK GRADE TIDAK CUKUP & TAWARAN BERALIH KE CAMPUR --}}
<div id="modalWarningGradeShortage" class="pk-modal-overlay">
    <div class="pk-modal-box is-warning" style="max-width: 580px;">
        <div class="pk-modal-head is-warning">
            <div class="pk-modal-head-left">
                <div class="pk-modal-head-icon is-warning">
                    <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                </div>
                <div>
                    <h3 id="gradeShortageModalTitle" class="pk-modal-head-title">
                        Stok Fisik Grade Terpilih Tidak Mencukupi
                    </h3>
                    <div class="pk-modal-head-sub">Kalkulasi Alokasi Resep Produksi (BOM)</div>
                </div>
            </div>
            <button type="button" onclick="closeWarningGradeShortageModal()" class="pk-modal-close-btn" title="Tutup">&times;</button>
        </div>

        <div class="pk-modal-body-pad">
            <div id="gradeShortageModalMessage" style="font-size: 0.85rem; color: #334155; line-height: 1.5; margin-bottom: 1rem;">
                {{-- Diisi secara dinamis oleh JavaScript --}}
            </div>

            <div class="pk-modal-info-box">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="flex-shrink: 0; margin-top: 2px;" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <div>
                    <strong style="color: #14532d; display: block; margin-bottom: 2px;">Opsi Solusi Rekomendasi:</strong>
                    Klik tombol <strong>Beralih ke Campur (Semua Grade)</strong> agar sistem otomatis memadukan sisa kuantitas dari batch grade lain yang tersedia (FIFO) sehingga seluruh target produksi terpenuhi 100%.
                </div>
            </div>

            <div class="pk-modal-footer-actions">
                <button type="button" onclick="switchBomGradeToCampurAndReload()" class="btn-modal-emerald">
                    <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                    </svg>
                    <span>Beralih ke Campur &amp; Penuhi Seluruhnya</span>
                </button>

                <button type="button" onclick="closeWarningGradeShortageModal()" class="btn-modal-outline">
                    Tetap Gunakan Stok yang Ada
                </button>
            </div>
        </div>
    </div>
</div>

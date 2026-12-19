{{-- MODAL SOFT-WARNING DUPLIKAT DOKUMEN PEMAKAIAN (BPPB) --}}
<div id="modalWarningDuplicatePemakaian" class="pk-modal-overlay no-print">
    <div class="pk-modal-box" style="max-width: 580px;" role="dialog" aria-modal="true" aria-labelledby="mwdModalTitle">
        <div class="pk-modal-head">
            <div class="pk-modal-head-left">
                <div class="pk-modal-head-icon">
                    <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                </div>
                <div>
                    <strong id="mwdModalTitle" class="pk-modal-head-title" style="display: block;">Terdeteksi BPPB Serupa Hari Ini</strong>
                    <span class="pk-modal-head-sub">Pastikan pengeluaran bahan ini bukan input ganda (duplikat)</span>
                </div>
            </div>
            <button type="button" onclick="window.pemakaianApp?.closeDuplicateWarningModal()" class="pk-modal-close-btn" title="Tutup" aria-label="Tutup">&times;</button>
        </div>

        <div class="pk-modal-body-pad">
            <p id="mwdSummaryText" style="font-size: 0.85rem; color: #334155; margin: 0 0 0.85rem 0; line-height: 1.5;">
                Sudah ada dokumen BPPB aktif dengan tanggal, shift, dan tujuan yang sama:
            </p>

            <div id="mwdMatchesList" style="max-height: 240px; overflow-y: auto; display: flex; flex-direction: column; gap: 0.6rem; margin-bottom: 1rem;">
                {{-- Diisi secara dinamis oleh JavaScript --}}
            </div>

            <div class="pk-modal-note-box">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="flex-shrink: 0; margin-top: 2px; color: #0f172a;" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <div>
                    <strong class="pk-modal-note-title">Catatan Operasional</strong>
                    Jika ini memang <strong>pengeluaran bahan tambahan / susulan</strong> untuk shift yang sama, Anda tetap dapat melanjutkan penyimpanan. Jika tidak yakin, klik <strong>Batal &amp; Cek Dulu</strong> agar stok gudang tidak terpotong dua kali.
                </div>
            </div>

            <div class="pk-modal-footer-end">
                <button type="button" onclick="window.pemakaianApp?.closeDuplicateWarningModal()" class="btn-modal-outline">
                    Batal &amp; Cek Dulu
                </button>
                <button type="button" id="btnConfirmSubmitDuplicate" class="btn-modal-dark">
                    <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                    </svg>
                    <span>Ya, Pengeluaran Susulan (Tetap Simpan)</span>
                </button>
            </div>
        </div>
    </div>
</div>

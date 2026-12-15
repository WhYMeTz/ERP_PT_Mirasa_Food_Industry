{{-- MODAL SOFT-WARNING DUPLIKAT DOKUMEN PEMAKAIAN (BPPB) --}}
<div id="modalWarningDuplicatePemakaian" class="pk-modal-overlay no-print">
    <div class="pk-modal-box is-warning" style="max-width: 580px;">
        <div class="pk-modal-head is-warning">
            <div class="pk-modal-head-left">
                <div class="pk-modal-head-icon is-warning">
                    <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                </div>
                <div>
                    <strong class="pk-modal-head-title" style="display: block;">Terdeteksi BPPB Serupa Hari Ini</strong>
                    <span class="pk-modal-head-sub">Pastikan pengeluaran bahan ini bukan input ganda (duplikat)</span>
                </div>
            </div>
            <button type="button" onclick="window.pemakaianApp?.closeDuplicateWarningModal()" class="pk-modal-close-btn" title="Tutup">&times;</button>
        </div>

        <div class="pk-modal-body-pad">
            <p id="mwdSummaryText" style="font-size: 0.85rem; color: #334155; margin: 0 0 0.85rem 0; line-height: 1.5;">
                Sudah ada dokumen BPPB aktif dengan tanggal, shift, dan tujuan yang sama:
            </p>

            <div id="mwdMatchesList" style="max-height: 240px; overflow-y: auto; display: flex; flex-direction: column; gap: 0.6rem; margin-bottom: 1rem;">
                {{-- Diisi secara dinamis oleh JavaScript --}}
            </div>

            <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 0.75rem 0.9rem; font-size: 0.8rem; color: #475569; line-height: 1.45; margin-bottom: 1.15rem;">
                Jika ini memang <strong>pengeluaran bahan tambahan / susulan</strong> untuk shift yang sama, Anda tetap dapat melanjutkan penyimpanan. Jika tidak yakin, klik <strong>Batal &amp; Cek Dulu</strong> agar stok gudang tidak terpotong dua kali.
            </div>

            <div class="pk-modal-footer-end">
                <button type="button" onclick="window.pemakaianApp?.closeDuplicateWarningModal()" class="btn-modal-outline">
                    Batal &amp; Cek Dulu
                </button>
                <button type="button" id="btnConfirmSubmitDuplicate" class="btn-modal-amber">
                    <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                    </svg>
                    <span>Ya, Pengeluaran Susulan (Tetap Simpan)</span>
                </button>
            </div>
        </div>
    </div>
</div>

{{-- MODAL SOFT-WARNING DUPLIKAT DOKUMEN PEMAKAIAN (BPPB) --}}
<div id="modalWarningDuplicatePemakaian" class="no-print" style="display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.65); z-index: 99999; align-items: center; justify-content: center; padding: 1rem; backdrop-filter: blur(2px);">
    <div style="background: #ffffff; border-radius: 12px; width: 100%; max-width: 580px; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25); overflow: hidden; border: 1.5px solid #fde68a; animation: modalFadeIn 0.2s cubic-bezier(0.16, 1, 0.3, 1);">

        {{-- Header Modal --}}
        <div style="background: linear-gradient(135deg, #fffbeb 0%, #fef3c7 100%); border-bottom: 1.5px solid #fde68a; padding: 1.1rem 1.35rem; display: flex; align-items: center; justify-content: space-between;">
            <div style="display: flex; align-items: center; gap: 0.75rem;">
                <div style="width: 40px; height: 40px; border-radius: 10px; background: #fef3c7; border: 1.5px solid #fcd34d; display: flex; align-items: center; justify-content: center; color: #b45309; flex-shrink: 0;">
                    <svg width="22" height="22" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                </div>
                <div>
                    <strong style="color: #92400e; font-size: 1.02rem; display: block; line-height: 1.25;">Terdeteksi BPPB Serupa Hari Ini</strong>
                    <span style="font-size: 0.775rem; color: #b45309;">Pastikan pengeluaran bahan ini bukan input ganda (duplikat)</span>
                </div>
            </div>
            <button type="button" onclick="window.pemakaianApp?.closeDuplicateWarningModal()" style="background: transparent; border: none; font-size: 1.35rem; color: #92400e; cursor: pointer; line-height: 1; padding: 0.2rem 0.45rem; border-radius: 6px;">&times;</button>
        </div>

        {{-- Isi Modal --}}
        <div style="padding: 1.25rem 1.35rem;">
            <p id="mwdSummaryText" style="font-size: 0.85rem; color: #334155; margin: 0 0 0.85rem 0; line-height: 1.5;">
                Sudah ada dokumen BPPB aktif dengan tanggal, shift, dan tujuan yang sama:
            </p>

            {{-- Daftar BPPB yang Sudah Ada --}}
            <div id="mwdMatchesList" style="max-height: 240px; overflow-y: auto; display: flex; flex-direction: column; gap: 0.6rem; margin-bottom: 1rem;">
                {{-- Diisi secara dinamis oleh JavaScript --}}
            </div>

            <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 0.75rem 0.9rem; font-size: 0.8rem; color: #475569; line-height: 1.45; margin-bottom: 1.15rem;">
                Jika ini memang <strong>pengeluaran bahan tambahan / susulan</strong> untuk shift yang sama, Anda tetap dapat melanjutkan penyimpanan. Jika tidak yakin, klik <strong>Batal &amp; Cek Dulu</strong> agar stok gudang tidak terpotong dua kali.
            </div>

            {{-- Tombol Aksi --}}
            <div style="display: flex; justify-content: flex-end; gap: 0.65rem; border-top: 1px solid #f1f5f9; padding-top: 0.95rem;">
                <button type="button" onclick="window.pemakaianApp?.closeDuplicateWarningModal()" class="btn btn-secondary" style="padding: 0.6rem 1.15rem; font-size: 0.85rem; font-weight: 600;">
                    Batal &amp; Cek Dulu
                </button>
                <button type="button" id="btnConfirmSubmitDuplicate" style="background: #d97706; color: #ffffff; border: none; border-radius: 6px; padding: 0.6rem 1.2rem; font-size: 0.85rem; font-weight: 700; display: inline-flex; align-items: center; gap: 0.45rem; cursor: pointer; box-shadow: 0 2px 4px rgba(217, 119, 6, 0.3);">
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                    Ya, Pengeluaran Susulan (Tetap Simpan)
                </button>
            </div>
        </div>
    </div>
</div>

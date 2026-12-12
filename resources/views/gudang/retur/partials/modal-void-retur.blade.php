{{-- MODAL KONFIRMASI VOID / PEMBATALAN RETUR PEMBELIAN --}}
<div id="modalVoidRetur" class="modal-overlay" style="display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.6); backdrop-filter: blur(2px); z-index: 999999; align-items: center; justify-content: center; padding: 1rem;">
    <div class="modal-container" style="background: #ffffff; border-radius: 12px; max-width: 480px; width: 100%; border: 1px solid #e2e8f0; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.12); overflow: hidden;">
        <div style="padding: 1.15rem 1.5rem; border-bottom: 1px solid #fecaca; display: flex; align-items: center; justify-content: space-between; background: #fef2f2;">
            <div style="display: flex; align-items: center; gap: 0.75rem;">
                <div style="width: 36px; height: 36px; border-radius: 8px; background: #dc2626; color: #ffffff; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                    <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                </div>
                <div>
                    <h3 style="font-size: 1rem; font-weight: 700; color: #991b1b; margin: 0;">Batalkan Dokumen Retur (Void)</h3>
                    <p style="font-size: 0.775rem; color: #b91c1c; margin: 0.15rem 0 0 0; font-family: monospace;" id="modalVoidReturNoLabel">-</p>
                </div>
            </div>
            <button type="button" onclick="closeVoidReturModal()" aria-label="Tutup" style="background: none; border: none; color: #64748b; font-size: 1.4rem; cursor: pointer; line-height: 1; padding: 0.25rem;">&times;</button>
        </div>

        <form id="formVoidRetur" method="POST" style="margin: 0;">
            @csrf
            <div style="padding: 1.25rem 1.5rem; display: flex; flex-direction: column; gap: 1rem;">
                <div style="padding: 0.75rem 0.9rem; background: #fef2f2; border: 1px solid #fecaca; border-radius: 8px; font-size: 0.8rem; color: #991b1b; line-height: 1.45;">
                    <strong>Dampak Operasional:</strong> Membatalkan dokumen retur ini akan mengembalikan stok fisik batch ke gudang serta membalik penyesuaian kuota PO (jika metode Replace). Dokumen yang sudah terhubung ke faktur hutang tidak dapat dibatalkan.
                </div>

                <div>
                    <label for="voidAlasanInput" style="display: block; font-size: 0.825rem; font-weight: 600; color: #0f172a; margin-bottom: 0.35rem;">
                        Alasan Pembatalan Dokumen <span style="color: #dc2626;">*</span>
                    </label>
                    <textarea id="voidAlasanInput" name="alasan" rows="3" required placeholder="Tuliskan alasan pembatalan dokumen retur..." style="width: 100%; padding: 0.55rem 0.75rem; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 0.85rem; color: #0f172a; resize: vertical; box-sizing: border-box;"></textarea>
                </div>
            </div>

            <div style="padding: 0.9rem 1.5rem; border-top: 1px solid #e2e8f0; background: #f8fafc; display: flex; justify-content: flex-end; gap: 0.65rem;">
                <button type="button" onclick="closeVoidReturModal()" class="btn btn-secondary" style="padding: 0.5rem 1rem; font-size: 0.85rem; background: #ffffff; border: 1px solid #cbd5e1; color: #0f172a;">
                    Batal
                </button>
                <button type="submit" id="btnConfirmVoidRetur" class="btn btn-danger" style="background: #dc2626; border: 1px solid #dc2626; color: #ffffff; padding: 0.5rem 1.2rem; font-size: 0.85rem; font-weight: 700;">
                    Konfirmasi Void Retur
                </button>
            </div>
        </form>
    </div>
</div>

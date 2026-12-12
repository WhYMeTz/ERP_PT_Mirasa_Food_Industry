{{-- MODAL KONFIRMASI PENERBITAN DOKUMEN RETUR PEMBELIAN --}}
<div id="modalConfirmRetur" class="modal-overlay" style="display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.55); backdrop-filter: blur(2px); z-index: 999999; align-items: center; justify-content: center; padding: 1rem;">
    <div class="modal-container" style="background: #ffffff; border-radius: 12px; max-width: 480px; width: 100%; border: 1px solid #e2e8f0; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.12); overflow: hidden;">
        <div style="padding: 1.15rem 1.5rem; border-bottom: 1px solid #e2e8f0; display: flex; align-items: center; justify-content: space-between; background: #f8fafc;">
            <div style="display: flex; align-items: center; gap: 0.75rem;">
                <div style="width: 36px; height: 36px; border-radius: 8px; background: #0f172a; color: #ffffff; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
                <div>
                    <h3 style="font-size: 1rem; font-weight: 700; color: #0f172a; margin: 0;">Konfirmasi Penerbitan Retur</h3>
                    <p style="font-size: 0.775rem; color: #64748b; margin: 0.15rem 0 0 0;">Periksa ringkasan sebelum stok batch dipotong.</p>
                </div>
            </div>
            <button type="button" onclick="closeConfirmReturModal()" aria-label="Tutup" style="background: none; border: none; color: #64748b; font-size: 1.4rem; cursor: pointer; line-height: 1; padding: 0.25rem;">&times;</button>
        </div>

        <div style="padding: 1.25rem 1.5rem; display: flex; flex-direction: column; gap: 0.85rem;">
            <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 0.85rem 1rem; display: grid; gap: 0.5rem; font-size: 0.825rem;">
                <div style="display: flex; justify-content: space-between; gap: 0.5rem;">
                    <span style="color: #64748b;">Mitra Supplier</span>
                    <strong id="confirmSupplierName" style="color: #0f172a; text-align: right;">-</strong>
                </div>
                <div style="display: flex; justify-content: space-between; gap: 0.5rem;">
                    <span style="color: #64748b;">Tindakan Retur</span>
                    <strong id="confirmTindakanLabel" style="color: #0f172a; text-align: right;">-</strong>
                </div>
                <div style="display: flex; justify-content: space-between; gap: 0.5rem;">
                    <span style="color: #64748b;">Jumlah Baris Item</span>
                    <strong id="confirmItemCount" style="color: #0f172a; font-family: monospace;">0 Item</strong>
                </div>
                <div style="display: flex; justify-content: space-between; gap: 0.5rem; padding-top: 0.45rem; border-top: 1px dashed #cbd5e1;">
                    <span style="color: #0f172a; font-weight: 700;">Total Nilai Retur</span>
                    <strong id="confirmTotalNominal" style="color: #0f172a; font-family: monospace; font-size: 0.95rem;">Rp 0</strong>
                </div>
            </div>

            <div style="font-size: 0.785rem; color: #475569; line-height: 1.45;">
                Stok fisik pada batch terpilih akan langsung dikurangi dan kartu mutasi stok akan diterbitkan secara atomik.
            </div>
        </div>

        <div style="padding: 0.9rem 1.5rem; border-top: 1px solid #e2e8f0; background: #f8fafc; display: flex; justify-content: flex-end; gap: 0.65rem;">
            <button type="button" onclick="closeConfirmReturModal()" class="btn btn-secondary" style="padding: 0.5rem 1rem; font-size: 0.85rem; background: #ffffff; border: 1px solid #cbd5e1; color: #0f172a;">
                Periksa Kembali
            </button>
            <button type="button" id="btnConfirmSubmitRetur" onclick="confirmAndSubmitRetur()" class="btn btn-primary" style="background: #0f172a; border: 1px solid #0f172a; color: #ffffff; padding: 0.5rem 1.25rem; font-size: 0.85rem; font-weight: 700;">
                Ya, Terbitkan Retur
            </button>
        </div>
    </div>
</div>

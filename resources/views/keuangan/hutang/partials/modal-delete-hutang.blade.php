<div class="modal-backdrop" id="modalDeleteHutang" style="display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.5); z-index: 10000; align-items: center; justify-content: center; padding: 1rem; backdrop-filter: blur(4px);">
    <div class="mac-modal-dialog" style="max-width: 480px; width: 100%; background: #ffffff; border-radius: 12px; border: 1px solid #fee2e2; box-shadow: 0 20px 25px -5px rgba(220,38,38,0.1), 0 8px 10px -6px rgba(0,0,0,0.1); overflow: hidden;">
        <div style="background: #fef2f2; padding: 1.15rem 1.25rem; border-bottom: 1px solid #fee2e2; display: flex; align-items: center; justify-content: space-between; gap: 0.75rem;">
            <div style="display: flex; align-items: center; gap: 0.75rem;">
                <div style="width: 36px; height: 36px; border-radius: 50%; background: #fee2e2; color: #dc2626; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                    <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                    </svg>
                </div>
                <div>
                    <h4 id="deleteHutangModalTitle" style="margin: 0; font-size: 1rem; font-weight: 700; color: #991b1b;">Batalkan Tagihan Hutang</h4>
                    <p id="deleteHutangModalSubtitle" style="margin: 0.2rem 0 0 0; font-size: 0.775rem; color: #b91c1c;">Tindakan Kritis &bull; Audit Trail</p>
                </div>
            </div>
            <button type="button" class="modal-close" onclick="closeModal('modalDeleteHutang')" aria-label="Tutup modal" style="background: transparent; border: none; color: #991b1b; font-size: 1.35rem; line-height: 1; cursor: pointer; padding: 0.25rem;">&times;</button>
        </div>

        <form id="formDeleteHutang" method="POST" action="">
            @csrf
            @method('DELETE')
            
            <div style="padding: 1.25rem;">
                <p style="margin: 0 0 0.85rem 0; font-size: 0.85rem; color: #475569; line-height: 1.5;">
                    <strong style="color: #991b1b;">PERINGATAN:</strong> Dokumen faktur <strong id="deleteHutangNoText" style="color: #0f172a;"></strong> senilai <strong id="deleteHutangValText" style="color: #0f172a;"></strong> akan dihapus/dibatalkan.
                </p>

                <div id="deleteHutangImpactBox" style="background: #fef2f2; border: 1px solid #fecaca; border-radius: 8px; padding: 0.75rem 0.95rem; font-size: 0.785rem; color: #991b1b; line-height: 1.45;">
                    Tagihan hanya dapat dibatalkan jika belum memiliki riwayat pembayaran (BKK). GRN yang terkait akan kembali ke antrean belum ditagihkan.
                </div>

                <div style="display: flex; justify-content: flex-end; gap: 0.65rem; margin-top: 1.25rem;">
                    <button type="button" class="btn-pill-outline" onclick="closeModal('modalDeleteHutang')">
                        Batal
                    </button>
                    <button type="submit" id="btnSubmitDeleteHutang" style="background: #dc2626; border: 1px solid #dc2626; color: #ffffff; font-weight: 600; font-size: 0.8125rem; border-radius: 9999px; padding: 0.55rem 1.25rem; cursor: pointer;">
                        Ya, Batalkan Tagihan
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

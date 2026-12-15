{{-- MODAL VOID RETUR PENJUALAN (INDEX — STANDAR ERP MONOKROM) --}}
<div id="modalVoidReturIndex" class="modal-overlay" style="display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.55); backdrop-filter: blur(2px); z-index: 999999; align-items: center; justify-content: center; padding: 1rem;">
    <div class="modal-container" style="background: #ffffff; border-radius: 16px; max-width: 480px; width: 100%; border: 1px solid #e2e8f0; box-shadow: 0 20px 35px -8px rgba(15, 23, 42, 0.22); overflow: hidden;">
        <div style="padding: 1.25rem 1.5rem; border-bottom: 1px solid #f1f5f9; display: flex; align-items: flex-start; justify-content: space-between; gap: 1rem;">
            <div>
                <h3 style="font-size: 1.05rem; font-weight: 700; color: #0f172a; margin: 0;">Batalkan Dokumen Retur (Void)</h3>
                <p style="font-size: 0.78rem; color: #64748b; margin: 0.2rem 0 0 0;" id="modalVoidReturNoLbl">-</p>
            </div>
            <button type="button" onclick="closeVoidModal()" style="width: 30px; height: 30px; border-radius: 9999px; border: 1px solid #e2e8f0; background: #ffffff; color: #64748b; font-size: 1.15rem; cursor: pointer; display: inline-flex; align-items: center; justify-content: center; line-height: 1;">&times;</button>
        </div>

        <form id="formVoidReturIndex" method="POST" novalidate style="margin: 0;">
            @csrf
            <div style="padding: 1.25rem 1.5rem; display: flex; flex-direction: column; gap: 1rem;">
                <div style="padding: 0.8rem 0.95rem; background: #fff1f2; border: 1px solid #fecdd3; border-radius: 10px; font-size: 0.8rem; color: #9f1239; line-height: 1.5;">
                    <strong>Dampak Operasional:</strong> Membatalkan retur ini akan otomatis mengeluarkan kembali stok fisik barang retur dari gudang dan mengembalikan nilai piutang tagihan customer ke kondisi semula.
                </div>

                <div>
                    <label for="rtVoidReasonInput" style="display: block; font-size: 0.8rem; font-weight: 700; color: #334155; margin-bottom: 0.35rem;">
                        Alasan Pembatalan Dokumen <span style="color: #dc2626;">*</span>
                    </label>
                    <textarea id="rtVoidReasonInput" name="reason" rows="3" placeholder="Contoh: Kesalahan input kuantitas retur / klaim customer dibatalkan..." style="width: 100%; box-sizing: border-box; padding: 0.55rem 0.75rem; border: 1.5px solid #cbd5e1; border-radius: 8px; font-size: 0.84rem; resize: vertical; outline: none; font-family: inherit;"></textarea>
                    <div id="rtVoidReasonErr" style="display: none; font-size: 0.75rem; font-weight: 600; color: #dc2626; margin-top: 0.3rem;">
                        Alasan pembatalan wajib diisi minimal 5 karakter.
                    </div>
                </div>
            </div>

            <div style="padding: 1rem 1.5rem; border-top: 1px solid #f1f5f9; background: #f8fafc; display: flex; justify-content: flex-end; gap: 0.6rem;">
                <button type="button" onclick="closeVoidModal()" style="height: 36px; padding: 0 1.1rem; border-radius: 9999px; border: 1px solid #cbd5e1; background: #ffffff; color: #334155; font-size: 0.8125rem; font-weight: 600; cursor: pointer;">
                    Batal
                </button>
                <button type="submit" style="height: 36px; padding: 0 1.25rem; border-radius: 9999px; border: 1px solid #be123c; background: #be123c; color: #ffffff; font-size: 0.8125rem; font-weight: 700; cursor: pointer;">
                    Konfirmasi Void Retur
                </button>
            </div>
        </form>
    </div>
</div>

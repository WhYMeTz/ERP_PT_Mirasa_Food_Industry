<div id="modalBatchStatus" style="display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.5); z-index: 9999; align-items: center; justify-content: center; padding: 1rem;">
    <div style="background: #ffffff; border-radius: 12px; border: 1px solid #e2e8f0; width: 100%; max-width: 440px; overflow: hidden; box-shadow: 0 20px 25px -5px rgba(15, 23, 42, 0.15);">
        <div style="padding: 1rem 1.25rem; background: #fef2f2; border-bottom: 1px solid #fecaca; display: flex; justify-content: space-between; align-items: center;">
            <h3 id="batchStatusModalTitle" style="margin: 0; font-size: 1rem; font-weight: 700; color: #0f172a;">Karantina Batch Stok</h3>
            <button type="button" onclick="closeBatchStatusModal()" style="background: transparent; border: none; font-size: 1.25rem; color: #64748b; cursor: pointer; line-height: 1;">&times;</button>
        </div>
        <form onsubmit="submitBatchStatusForm(event)" style="padding: 1.25rem;">
            <input type="hidden" id="batchStatusStokId" value="">
            <input type="hidden" id="batchStatusTarget" value="">

            <p id="batchStatusModalDesc" style="margin: 0 0 0.75rem 0; font-size: 0.85rem; color: #475569; line-height: 1.45;"></p>

            <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 0.65rem 0.85rem; margin-bottom: 1rem; font-size: 0.825rem;">
                <span style="color: #64748b;">Nomor Batch:</span>
                <strong id="batchStatusNoLabel" style="font-family: monospace; color: #0f172a; margin-left: 0.35rem;">-</strong>
            </div>

            <div style="margin-bottom: 1rem;">
                <label for="batchStatusAlasan" style="display: block; font-size: 0.8rem; font-weight: 600; color: #334155; margin-bottom: 0.35rem;">Catatan / Alasan (Opsional)</label>
                <textarea id="batchStatusAlasan" rows="2" class="form-control" placeholder="Contoh: Kemasan rusak, menunggu hasil QC ulang..." style="width: 100%; font-size: 0.85rem; border: 1px solid #cbd5e1; border-radius: 6px; padding: 0.5rem;"></textarea>
            </div>

            <div id="batchStatusError" style="display: none; background: #fef2f2; color: #b91c1c; border: 1px solid #fecaca; border-radius: 6px; padding: 0.5rem 0.75rem; font-size: 0.8rem; margin-bottom: 0.85rem;"></div>

            <div style="display: flex; justify-content: flex-end; gap: 0.5rem;">
                <button type="button" onclick="closeBatchStatusModal()" class="btn btn-secondary btn-sm" style="padding: 0.45rem 0.9rem;">Batal</button>
                <button type="submit" id="batchStatusSubmitBtn" class="btn btn-primary btn-sm" style="padding: 0.45rem 0.9rem; border: none; color: #ffffff; font-weight: 600;">Simpan</button>
            </div>
        </form>
    </div>
</div>

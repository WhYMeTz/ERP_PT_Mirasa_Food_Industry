<div id="modalImportSupplier" class="sup-modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="modalImportSupplierTitle">
    <div class="sup-modal-dialog">
        <div class="sup-modal-header">
            <h3 id="modalImportSupplierTitle" class="sup-modal-title">Import Data Supplier</h3>
            <button type="button" class="sup-modal-close" onclick="closeSupModal('modalImportSupplier')" aria-label="Tutup">&times;</button>
        </div>

        <form action="{{ url('master-supplier/import') }}" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="sup-modal-body">
                <div class="sup-import-info-box">
                    <p style="margin: 0 0 0.65rem 0;">
                        <strong>Belum punya format file?</strong> Unduh template Excel berisi kolom standar sistem.
                    </p>
                    <a href="{{ url('master-supplier/template') }}" class="btn-modal-secondary">
                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                        </svg>
                        <span>Download Template Import</span>
                    </a>
                </div>

                <div>
                    <label for="import_file" style="display: block; font-size: 0.8125rem; font-weight: 600; color: #334155; margin-bottom: 0.4rem;">
                        File Excel <span style="color: #dc2626;">*</span>
                    </label>
                    <input type="file"
                           id="import_file"
                           name="file"
                           accept=".xlsx,.xls"
                           required
                           style="width: 100%; padding: 0.5rem; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 0.8125rem; box-sizing: border-box;">
                    <small style="color: #64748b; display: block; margin-top: 0.35rem; font-size: 0.75rem;">
                        Format: .xlsx atau .xls. Maksimal 5 MB.
                    </small>
                    <ul class="sup-import-list">
                        <li>Kode Supplier yang sudah terdaftar akan diperbarui, bukan dobel.</li>
                        <li>Jika ada baris yang tidak valid, seluruh proses import dibatalkan.</li>
                    </ul>
                </div>
            </div>

            <div class="sup-modal-footer">
                <button type="button" class="btn-modal-secondary" onclick="closeSupModal('modalImportSupplier')">Batal</button>
                <button type="submit" class="btn-modal-primary">Import Data</button>
            </div>
        </form>
    </div>
</div>

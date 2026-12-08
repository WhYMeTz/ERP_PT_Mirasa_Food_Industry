<div id="modalImportCustomer" class="modal-backdrop">
    <div class="modal-dialog">
        <div class="modal-header">
            <h2 class="modal-title">Import Data Customer</h2>
            <button type="button" class="modal-close" onclick="closeModal('modalImportCustomer')">&times;</button>
        </div>
        <form action="{{ url('master-customer/import') }}" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="modal-body">
                <div style="background: #f0f9ff; border: 1px solid #bae6fd; border-radius: 8px; padding: 1rem; margin-bottom: 1.25rem; font-size: 0.875rem; color: #075985;">
                    <p style="margin-bottom: 0.75rem;"><strong>Belum punya format file?</strong> Unduh template berisi judul kolom yang sesuai.</p>
                    <a href="{{ url('master-customer/template') }}" class="btn btn-secondary btn-sm">⇩ Download Template Import</a>
                </div>
                <div class="form-group" style="margin-bottom: 0;">
                    <label for="import_file" class="form-label">File Excel <span style="color:#ef4444;">*</span></label>
                    <input type="file" id="import_file" name="file" accept=".xlsx,.xls" class="form-control" required>
                    <small style="color: #64748b; display: block; margin-top: 0.25rem;">Format: .xlsx atau .xls. Maksimal 5 MB.</small>
                    <ul style="color: #64748b; font-size: 0.75rem; margin: 0.75rem 0 0 1rem;">
                        <li>Kode Customer yang sudah terdaftar akan <strong>diperbarui</strong>, bukan dobel.</li>
                        <li>Jika ada baris yang salah, seluruh import dibatalkan.</li>
                    </ul>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('modalImportCustomer')">Batal</button>
                <button type="submit" class="btn btn-primary">Import</button>
            </div>
        </form>
    </div>
</div>

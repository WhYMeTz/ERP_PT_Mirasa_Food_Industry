{{-- MODAL IMPORT MASTER BARANG DARI EXCEL (CLEAN ENTERPRISE MINIMALIST) --}}
<div id="modalImportBarang" class="modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="modalImportBarangTitle">
    <div class="modal-dialog brg-modal-dialog brg-modal-dialog-sm">
        <div class="brg-modal-header">
            <div class="brg-modal-title-wrap">
                <span class="brg-modal-icon">
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/>
                    </svg>
                </span>
                <div>
                    <h2 id="modalImportBarangTitle" class="brg-modal-title">Impor Master Barang</h2>
                    <p class="brg-modal-subtitle">Unggah spreadsheet Excel atau CSV untuk sinkronisasi massal</p>
                </div>
            </div>
            <button type="button" class="brg-modal-close" onclick="closeModal('modalImportBarang')" aria-label="Tutup modal">
                <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <form id="formImportBarang" action="{{ route('master.barang.import') }}" method="POST" enctype="multipart/form-data" novalidate>
            @csrf
            <div class="brg-modal-body">
                <div class="brg-info-box">
                    <div class="brg-info-title">Ketentuan Format File</div>
                    <ul class="brg-info-list">
                        <li>Gunakan template resmi sistem agar format kolom terbaca akurat.</li>
                        <li><strong>Kode Barang</strong> boleh dikosongkan (otomatis dibuat sistem).</li>
                        <li>Jika Kode Barang sudah terdaftar, data diperbarui otomatis (UPSERT).</li>
                        <li>Format yang didukung: <strong>.xlsx, .xls, .csv</strong> (maks. 10MB).</li>
                    </ul>
                    <div class="brg-info-actions">
                        <a href="{{ route('master.barang.template') }}" class="brg-btn-inline">
                            <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                            </svg>
                            <span>Unduh Template Excel (.xlsx)</span>
                        </a>
                    </div>
                </div>

                <div class="brg-form-group brg-mb-0">
                    <label for="excel_file" class="brg-form-label">Pilih File Excel / CSV <span class="brg-required">*</span></label>
                    <input type="file" id="excel_file" name="excel_file" accept=".xlsx,.xls,.csv" class="brg-form-control brg-file-input" required>
                    <div class="field-error-text" data-error-for="excel_file"></div>
                    <small class="brg-form-hint">Pastikan data berada di sheet pertama dan dimulai dari baris ke-4 sesuai template.</small>
                </div>
            </div>

            <div class="brg-modal-footer">
                <button type="button" class="brg-btn-secondary" onclick="closeModal('modalImportBarang')">Batal</button>
                <button type="submit" class="brg-btn-primary">Mulai Impor Data</button>
            </div>
        </form>
    </div>
</div>

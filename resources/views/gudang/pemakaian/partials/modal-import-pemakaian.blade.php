{{-- MODAL IMPORT EXCEL PEMAKAIAN BAHAN --}}
<div id="modal-import-pemakaian" class="pk-modal-backdrop" onclick="if(event.target === this) closeImportPemakaianModal()" data-auto-open="{{ (session('warning') || session('error')) ? '1' : '0' }}" style="display: none;">
    <div class="pk-modal-dialog is-wide" role="dialog" aria-modal="true" aria-labelledby="importModalTitle">
        <div class="pk-modal-header">
            <div class="pk-modal-header-left">
                <div class="pk-modal-icon-circle">
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/>
                    </svg>
                </div>
                <div>
                    <h3 id="importModalTitle" class="pk-modal-title">Import Pemakaian Bahan dari Excel</h3>
                    <p class="pk-modal-subtitle">Upload file .xlsx sesuai template resmi ERP Mirasa</p>
                </div>
            </div>
            <button type="button" onclick="closeImportPemakaianModal()" class="pk-modal-close" title="Tutup">&times;</button>
        </div>

        <div class="pk-modal-body">
            @if(session('success'))
                <div class="pk-flash-alert is-success">{{ session('success') }}</div>
            @endif
            @if(session('warning'))
                <div class="pk-flash-alert is-warning">{{ session('warning') }}</div>
            @endif
            @if(session('error'))
                <div class="pk-flash-alert is-danger">{{ session('error') }}</div>
            @endif

            <div class="pk-modal-summary-box" style="font-size: 0.8125rem; color: #475569;">
                <div style="font-weight: 700; color: #0f172a; margin-bottom: 0.4rem;">Panduan Import:</div>
                <ol style="margin: 0; padding-left: 1.25rem; line-height: 1.7;">
                    <li>Download template resmi terlebih dahulu.</li>
                    <li>Isi data di sheet <strong>Barang Keluar</strong> mulai baris ke-7.</li>
                    <li>Gunakan sheet <em>Ref. Kode Barang</em> &amp; <em>Ref. Gudang</em> sebagai referensi.</li>
                    <li>Baris dengan <strong>No. Dokumen sama</strong> dianggap satu dokumen pengeluaran.</li>
                    <li>Batch &amp; stok harus sudah tersedia di gudang yang dituju.</li>
                </ol>
            </div>

            <a href="{{ route('gudang.pemakaian.download-template') }}" class="btn-pill-outline" style="width: 100%; margin-bottom: 1.15rem; box-sizing: border-box;">
                <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3M3 17V7a2 2 0 012-2h6l2 2h6a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2z"/>
                </svg>
                <span>Download Template Import (.xlsx)</span>
            </a>

            <form id="form-import-pemakaian" method="POST" action="{{ route('gudang.pemakaian.import-excel') }}" enctype="multipart/form-data">
                @csrf
                <div style="margin-bottom: 1.15rem;">
                    <label for="import_file_pemakaian" style="display: block; font-size: 0.8125rem; font-weight: 600; color: #0f172a; margin-bottom: 0.45rem;">
                        Pilih File Excel (.xlsx / .xls)
                    </label>
                    <input type="file" name="import_file" id="import_file_pemakaian" accept=".xlsx,.xls" class="pk-file-input" required>
                    @error('import_file')
                        <div style="color: #dc2626; font-size: 0.8rem; margin-top: 0.3rem;">{{ $message }}</div>
                    @enderror
                    <div style="font-size: 0.75rem; color: #64748b; margin-top: 0.35rem;">
                        Maksimal 5 MB. Hanya format .xlsx dan .xls. Batch harus sudah ada di stok gudang.
                    </div>
                </div>

                <div class="pk-modal-actions">
                    <button type="button" onclick="closeImportPemakaianModal()" class="btn-pill-outline">Batal</button>
                    <button type="submit" id="btn-import-pakai" class="btn-pill-dark">
                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/>
                        </svg>
                        <span>Proses Import</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

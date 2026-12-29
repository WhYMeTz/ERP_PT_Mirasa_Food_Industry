{{-- MODAL IMPOR DATA HASIL PRODUKSI DARI EXCEL (OBSIDIAN SLATE ENTERPRISE) --}}
<div id="modal-import-hasil"
     role="dialog"
     aria-modal="true"
     aria-labelledby="modalImportHasilTitle"
     style="display: none; position: fixed; inset: 0; z-index: 9999; background: rgba(15, 23, 42, 0.58); backdrop-filter: blur(3px); align-items: center; justify-content: center; padding: 1.25rem;"
     onclick="if (event.target === this) this.style.display = 'none';">
    <div style="background: #ffffff; border-radius: 12px; border: 1px solid #e2e8f0; box-shadow: 0 24px 48px -12px rgba(15, 23, 42, 0.24); width: 100%; max-width: 540px; overflow: hidden; display: flex; flex-direction: column;">

        {{-- HEADER MODAL --}}
        <div style="padding: 1.1rem 1.35rem; background: #ffffff; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; gap: 0.75rem;">
            <div style="display: flex; align-items: center; gap: 0.75rem; min-width: 0;">
                <div style="width: 38px; height: 38px; border-radius: 9px; background: #f8fafc; border: 1px solid #e2e8f0; color: #0f172a; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/>
                    </svg>
                </div>
                <div style="min-width: 0;">
                    <h3 id="modalImportHasilTitle" style="margin: 0; font-size: 0.98rem; font-weight: 800; color: #0f172a; line-height: 1.3;">
                        Impor Hasil Produksi
                    </h3>
                    <p style="margin: 2px 0 0 0; font-size: 0.78rem; color: #64748b; line-height: 1.35;">
                        Unggah spreadsheet Excel untuk input massal hasil produksi &amp; WIP
                    </p>
                </div>
            </div>
            <button type="button"
                    onclick="document.getElementById('modal-import-hasil').style.display='none'"
                    aria-label="Tutup modal"
                    style="width: 32px; height: 32px; border-radius: 7px; background: #f8fafc; border: 1px solid #e2e8f0; color: #475569; display: inline-flex; align-items: center; justify-content: center; cursor: pointer; flex-shrink: 0; font-size: 1.2rem; line-height: 1;">
                &times;
            </button>
        </div>

        {{-- FORM BODY + FOOTER --}}
        <form method="POST" action="{{ route('produksi.import-excel') }}" enctype="multipart/form-data" id="form-import-hasil">
            @csrf
            <div style="padding: 1.35rem; display: flex; flex-direction: column; gap: 1.1rem;">

                {{-- LANGKAH 1: TEMPLATE RESMI --}}
                <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.85rem; padding: 0.85rem 1rem; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 9px;">
                    <div style="display: flex; align-items: flex-start; gap: 0.65rem; min-width: 0;">
                        <div style="width: 32px; height: 32px; border-radius: 7px; background: #ecfdf5; border: 1px solid #a7f3d0; color: #0f766e; display: flex; align-items: center; justify-content: center; flex-shrink: 0; margin-top: 1px;">
                            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                            </svg>
                        </div>
                        <div style="min-width: 0;">
                            <div style="font-size: 0.83rem; font-weight: 700; color: #0f172a; line-height: 1.3;">
                                Template Resmi Hasil Produksi
                            </div>
                            <div style="font-size: 0.74rem; color: #64748b; line-height: 1.4; margin-top: 2px;">
                                Isi di sheet <strong style="color: #334155;">Hasil Produksi</strong> mulai baris ke-7. Referensi kode tersedia di sheet <em>Ref. Kode Barang</em> &amp; <em>Ref. Gudang</em>.
                            </div>
                        </div>
                    </div>
                    <a href="{{ route('produksi.download-template') }}"
                       style="display: inline-flex; align-items: center; gap: 0.35rem; background: #ffffff; border: 1px solid #cbd5e1; color: #0f172a; font-weight: 700; font-size: 0.78rem; padding: 0.48rem 0.85rem; border-radius: 7px; text-decoration: none; white-space: nowrap; flex-shrink: 0; transition: border-color 0.15s, background 0.15s;"
                       onmouseover="this.style.borderColor='#94a3b8'; this.style.background='#f1f5f9';"
                       onmouseout="this.style.borderColor='#cbd5e1'; this.style.background='#ffffff';">
                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                        </svg>
                        <span>Unduh .xlsx</span>
                    </a>
                </div>

                {{-- LANGKAH 2: DROPZONE FILE EXCEL --}}
                <div>
                    <label for="import_file" style="display: block; font-size: 0.8rem; font-weight: 700; color: #1e293b; margin-bottom: 0.45rem;">
                        File Excel Hasil Produksi <span style="color: #dc2626;">*</span>
                    </label>

                    <input type="file" name="import_file" id="import_file" accept=".xlsx,.xls" required
                           style="position: absolute; width: 1px; height: 1px; opacity: 0; overflow: hidden; pointer-events: none;">

                    <div id="importHasilDropzone"
                         tabindex="0"
                         role="button"
                         aria-label="Pilih atau seret file Excel ke sini"
                         onclick="document.getElementById('import_file').click()"
                         onkeydown="if (event.key === 'Enter' || event.key === ' ') { event.preventDefault(); document.getElementById('import_file').click(); }"
                         style="border: 1.5px dashed #cbd5e1; border-radius: 10px; background: #ffffff; padding: 1.45rem 1rem; text-align: center; cursor: pointer; transition: border-color 0.15s, background 0.15s;">

                        {{-- State Kosong --}}
                        <div id="importHasilEmptyState">
                            <div style="width: 40px; height: 40px; margin: 0 auto 0.6rem auto; border-radius: 9px; background: #f8fafc; border: 1px solid #e2e8f0; color: #475569; display: flex; align-items: center; justify-content: center;">
                                <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"/>
                                </svg>
                            </div>
                            <div style="font-size: 0.84rem; color: #334155; font-weight: 600;">
                                <span style="color: #0f172a; text-decoration: underline; text-underline-offset: 2px;">Pilih file Excel</span> atau seret ke area ini
                            </div>
                            <div style="font-size: 0.74rem; color: #94a3b8; margin-top: 0.25rem;">
                                Format didukung: .xlsx, .xls &bull; Maksimal 5 MB
                            </div>
                        </div>

                        {{-- State File Terpilih --}}
                        <div id="importHasilFileState" style="display: none; align-items: center; justify-content: space-between; gap: 0.75rem; text-align: left; padding: 0.2rem 0.35rem;">
                            <div style="display: flex; align-items: center; gap: 0.65rem; min-width: 0;">
                                <div style="width: 34px; height: 34px; border-radius: 8px; background: #ecfdf5; border: 1px solid #a7f3d0; color: #0f766e; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                    </svg>
                                </div>
                                <div style="min-width: 0;">
                                    <div id="importHasilFileName" style="font-size: 0.83rem; font-weight: 700; color: #0f172a; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">-</div>
                                    <div id="importHasilFileMeta" style="font-size: 0.73rem; color: #64748b; margin-top: 1px;">-</div>
                                </div>
                            </div>
                            <button type="button"
                                    onclick="event.stopPropagation(); window.resetImportHasilFile();"
                                    style="background: #f8fafc; border: 1px solid #cbd5e1; color: #475569; font-size: 0.74rem; font-weight: 600; padding: 0.3rem 0.65rem; border-radius: 6px; cursor: pointer; flex-shrink: 0;">
                                Ganti
                            </button>
                        </div>
                    </div>

                    @if(isset($errors) && $errors->has('import_file'))
                        <div style="color: #dc2626; font-size: 0.78rem; font-weight: 600; margin-top: 0.4rem;">
                            {{ $errors->first('import_file') }}
                        </div>
                    @endif

                    <div style="font-size: 0.74rem; color: #64748b; margin-top: 0.5rem; line-height: 1.45;">
                        Baris dengan <strong style="color: #334155;">No. Dokumen</strong> yang sama otomatis dikelompokkan menjadi satu lembar kerja produksi.
                    </div>
                </div>
            </div>

            {{-- FOOTER MODAL --}}
            <div style="padding: 0.85rem 1.35rem; background: #f8fafc; border-top: 1px solid #e2e8f0; display: flex; justify-content: flex-end; align-items: center; gap: 0.6rem;">
                <button type="button"
                        onclick="document.getElementById('modal-import-hasil').style.display='none'"
                        style="background: #ffffff; color: #334155; border: 1px solid #cbd5e1; border-radius: 7px; padding: 0.52rem 1rem; font-size: 0.82rem; font-weight: 600; cursor: pointer;">
                    Batal
                </button>
                <button type="submit"
                        id="btn-import-submit"
                        style="background: #0f172a; color: #ffffff; border: 1px solid #0f172a; border-radius: 7px; padding: 0.52rem 1.15rem; font-size: 0.82rem; font-weight: 700; cursor: pointer; display: inline-flex; align-items: center; gap: 0.4rem;">
                    <span>Mulai Impor Data</span>
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    (function () {
        const input = document.getElementById('import_file');
        const dropzone = document.getElementById('importHasilDropzone');
        const emptyState = document.getElementById('importHasilEmptyState');
        const fileState = document.getElementById('importHasilFileState');
        const fileNameEl = document.getElementById('importHasilFileName');
        const fileMetaEl = document.getElementById('importHasilFileMeta');
        const form = document.getElementById('form-import-hasil');
        const submitBtn = document.getElementById('btn-import-submit');

        if (!input || !dropzone) return;

        function formatBytes(bytes) {
            if (bytes < 1024) return bytes + ' B';
            if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(1) + ' KB';
            return (bytes / (1024 * 1024)).toFixed(2) + ' MB';
        }

        function renderFileState() {
            const file = input.files && input.files[0];
            if (file) {
                fileNameEl.textContent = file.name;
                fileMetaEl.textContent = formatBytes(file.size) + ' • Siap diimpor';
                emptyState.style.display = 'none';
                fileState.style.display = 'flex';
                dropzone.style.borderColor = '#0f766e';
                dropzone.style.borderStyle = 'solid';
                dropzone.style.background = '#f8fafc';
            } else {
                emptyState.style.display = 'block';
                fileState.style.display = 'none';
                dropzone.style.borderColor = '#cbd5e1';
                dropzone.style.borderStyle = 'dashed';
                dropzone.style.background = '#ffffff';
            }
        }

        window.resetImportHasilFile = function () {
            input.value = '';
            renderFileState();
        };

        input.addEventListener('change', renderFileState);

        ['dragenter', 'dragover'].forEach((evt) => {
            dropzone.addEventListener(evt, (e) => {
                e.preventDefault();
                e.stopPropagation();
                dropzone.style.borderColor = '#0f172a';
                dropzone.style.background = '#f8fafc';
            });
        });

        ['dragleave', 'drop'].forEach((evt) => {
            dropzone.addEventListener(evt, (e) => {
                e.preventDefault();
                e.stopPropagation();
                if (evt === 'drop' && e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files.length) {
                    input.files = e.dataTransfer.files;
                }
                renderFileState();
            });
        });

        if (form && submitBtn) {
            form.addEventListener('submit', function () {
                if (!input.files || !input.files.length) return;
                submitBtn.disabled = true;
                submitBtn.style.opacity = '0.75';
                submitBtn.innerHTML = '<span>Memproses Impor...</span>';
            });
        }
    })();
</script>

{{-- MODAL IMPORT EXCEL SATUAN (OBSIDIAN SLATE STANDARD) --}}
<div id="modalImportSatuan" class="modal-backdrop">
    <div class="brg-modal-dialog" style="max-width: 540px;">
        <div class="brg-modal-header">
            <div class="brg-modal-header-left">
                <span class="brg-modal-icon-badge">
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/>
                    </svg>
                </span>
                <div>
                    <h3 class="brg-modal-title">Import Master Data Satuan</h3>
                    <p class="brg-modal-subtitle">Unggah berkas Excel (.xlsx / .xls) untuk menambah atau memperbarui satuan secara massal.</p>
                </div>
            </div>
            <button type="button" class="brg-modal-close" onclick="closeModal('modalImportSatuan')" aria-label="Tutup modal">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <form id="formImportSatuan" action="{{ route('master.satuan.import') }}" method="POST" enctype="multipart/form-data" novalidate>
            @csrf
            <div class="brg-modal-body" style="display: flex; flex-direction: column; gap: 1rem;">
                {{-- Kotak Template & Petunjuk Ringkas --}}
                <div style="display: flex; align-items: center; justify-content: space-between; gap: 1rem; padding: 0.85rem 1rem; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px;">
                    <div>
                        <div style="font-size: 0.8125rem; font-weight: 700; color: #0f172a;">Belum memiliki format Excel?</div>
                        <div style="font-size: 0.75rem; color: #64748b; margin-top: 0.15rem;">
                            Kolom wajib: <code style="font-size: 0.72rem; background: #e2e8f0; padding: 0.1rem 0.35rem; border-radius: 4px; color: #0f172a;">kode_satuan</code> &amp; <code style="font-size: 0.72rem; background: #e2e8f0; padding: 0.1rem 0.35rem; border-radius: 4px; color: #0f172a;">nama_satuan</code>
                        </div>
                    </div>
                    @if (Auth::user()?->canCreateMasterSatuan())
                        <a href="{{ route('master.satuan.template') }}" class="btn-pill-outline" style="flex-shrink: 0; font-size: 0.78rem; padding: 0.45rem 0.85rem;">
                            <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                            </svg>
                            <span>Unduh Template</span>
                        </a>
                    @endif
                </div>

                {{-- Area Unggah 1-Klik Bersih --}}
                <div class="form-group" style="margin-bottom: 0;">
                    <label class="form-label" style="margin-bottom: 0.45rem;">Berkas Excel <span style="color: #dc2626;">*</span></label>
                    <input type="file"
                           id="inputImportSatuanFile"
                           name="file"
                           accept=".xlsx,.xls,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,application/vnd.ms-excel"
                           style="display: none;">

                    <div id="satuanImportDropzone"
                         onclick="document.getElementById('inputImportSatuanFile').click()"
                         style="border: 1.5px dashed #cbd5e1; border-radius: 10px; padding: 1.35rem 1rem; text-align: center; background: #ffffff; cursor: pointer; transition: border-color 0.15s ease, background-color 0.15s ease;">
                        <div style="width: 38px; height: 38px; border-radius: 9px; background: #f1f5f9; color: #0f172a; display: inline-flex; align-items: center; justify-content: center; margin-bottom: 0.55rem;">
                            <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                            </svg>
                        </div>
                        <div id="satuanImportFileLabel" style="font-size: 0.84rem; font-weight: 600; color: #0f172a;">
                            Klik untuk memilih berkas Excel
                        </div>
                        <div id="satuanImportFileMeta" style="font-size: 0.75rem; color: #64748b; margin-top: 0.2rem;">
                            Format .xlsx atau .xls &middot; Maksimal 5 MB
                        </div>
                        <div style="margin-top: 0.75rem;">
                            <span class="btn-pill-outline" style="font-size: 0.76rem; padding: 0.38rem 0.85rem; pointer-events: none;">
                                Pilih Berkas
                            </span>
                        </div>
                    </div>

                    @if (isset($errors) && $errors->has('file'))
                        <div style="margin-top: 0.6rem; padding: 0.7rem 0.85rem; border-radius: 8px; background: #fef2f2; border: 1px solid #fecaca; color: #b91c1c; font-size: 0.78rem; line-height: 1.45;">
                            @foreach ($errors->get('file') as $errMsg)
                                <div>&bull; {{ $errMsg }}</div>
                            @endforeach
                        </div>
                    @endif
                </div>

                <div style="font-size: 0.75rem; color: #64748b; line-height: 1.5; padding: 0.65rem 0.85rem; background: #f8fafc; border-radius: 8px; border: 1px solid #f1f5f9;">
                    Kode satuan yang sudah terdaftar akan diperbarui otomatis nama satuannya. Jika terdapat satu baris yang tidak valid, seluruh proses import dibatalkan agar data tetap konsisten.
                </div>
            </div>

            <div class="brg-modal-footer">
                <button type="button" class="btn-pill-outline" onclick="closeModal('modalImportSatuan')">Batal</button>
                <button type="submit" class="btn-pill-dark">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/>
                    </svg>
                    <span>Mulai Import</span>
                </button>
            </div>
        </form>
    </div>
</div>

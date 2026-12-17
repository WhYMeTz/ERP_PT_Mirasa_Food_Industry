{{-- MODAL KONFIRMASI HAPUS FORMULA RESEP (BOM) --}}
<div id="modalDeleteResep" class="bom-delete-backdrop" onclick="if(event.target === this) closeModal('modalDeleteResep')">
    <div class="bom-delete-dialog" role="dialog" aria-modal="true" aria-labelledby="deleteResepTitle">
        <div class="bom-delete-header">
            <div class="bom-delete-title-wrap">
                <div class="bom-delete-icon">
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                </div>
                <h2 id="deleteResepTitle" class="bom-delete-title">Konfirmasi Hapus Formula Resep</h2>
            </div>
            <button type="button" class="bom-delete-close" onclick="closeModal('modalDeleteResep')" aria-label="Tutup">&times;</button>
        </div>
        <form id="formDeleteResep" method="POST">
            @csrf
            @method('DELETE')
            <div class="bom-delete-body">
                <p class="bom-delete-lead">
                    Apakah Anda yakin ingin menghapus formula resep (Bill of Materials) berikut?
                </p>
                <div id="deleteResepInfo" class="bom-delete-info-box">
                    {{-- Diisi secara dinamis oleh JavaScript --}}
                </div>
                <div class="bom-delete-warning">
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="flex-shrink: 0; margin-top: 1px;" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                    <span>
                        Resep yang dihapus tidak dapat dipilih kembali pada transaksi pengeluaran bahan produksi otomatis. Riwayat pemakaian sebelumnya tetap tersimpan.
                    </span>
                </div>
            </div>
            <div class="bom-delete-footer">
                <button type="button" class="btn-pill-outline" onclick="closeModal('modalDeleteResep')">Batal</button>
                <button type="submit" class="btn-bom-danger">Ya, Hapus Formula</button>
            </div>
        </form>
    </div>
</div>

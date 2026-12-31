<div id="modalDeleteSupplier" class="sup-modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="modalDeleteSupplierTitle">
    <div class="sup-modal-dialog">
        <div class="sup-modal-header is-danger">
            <h3 id="modalDeleteSupplierTitle" class="sup-modal-title">
                <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                </svg>
                <span>Konfirmasi Nonaktifkan Supplier</span>
            </h3>
            <button type="button" class="sup-modal-close" onclick="closeSupModal('modalDeleteSupplier')" aria-label="Tutup">&times;</button>
        </div>

        <form id="formDeleteSupplier" method="POST" action="">
            @csrf
            @method('DELETE')
            <div class="sup-modal-body">
                <p style="font-size: 0.85rem; color: #334155; margin: 0 0 0.85rem 0;">
                    Apakah Anda yakin ingin menonaktifkan data mitra supplier berikut?
                </p>

                <div class="sup-delete-preview">
                    <div class="sup-delete-code" id="deleteSupplierCd">-</div>
                    <div class="sup-delete-name" id="deleteSupplierNm">-</div>
                </div>

                <p class="sup-delete-warning">
                    Supplier yang dinonaktifkan tidak akan muncul lagi pada opsi pemilihan pemasok saat pembuatan Purchase Order (PO) atau Penerimaan Barang baru.
                </p>
            </div>

            <div class="sup-modal-footer">
                <button type="button" class="btn-modal-secondary" onclick="closeSupModal('modalDeleteSupplier')">Batal</button>
                <button type="submit" class="btn-modal-danger">Ya, Nonaktifkan</button>
            </div>
        </form>
    </div>
</div>

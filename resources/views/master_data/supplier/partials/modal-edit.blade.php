{{-- MODAL EDIT SUPPLIER --}}
<div id="modalEditSupplier" class="modal-backdrop">
    <div class="modal-dialog">
        <div class="modal-header">
            <h2 class="modal-title">Edit Data Supplier</h2>
            <button type="button" class="modal-close" onclick="closeModal('modalEditSupplier')">&times;</button>
        </div>
        <form id="formEditSupplier" method="POST">
            @csrf
            @method('PUT')
            <div class="modal-body" style="max-height: 65vh; overflow-y: auto;">
                <div class="form-group">
                    <label for="edit_supplier_cd" class="form-label">Kode Supplier <span style="color:#ef4444;">*</span></label>
                    <input type="text" id="edit_supplier_cd" name="supplier_cd" class="form-control" style="text-transform: uppercase;" required>
                </div>
                <div class="form-group">
                    <label for="edit_supplier_nm" class="form-label">Nama Supplier / Mitra <span style="color:#ef4444;">*</span></label>
                    <input type="text" id="edit_supplier_nm" name="supplier_nm" class="form-control" required>
                </div>
                <div class="form-group">
                    <label for="edit_cp_nm" class="form-label">CP (Contact Person)</label>
                    <input type="text" id="edit_cp_nm" name="cp_nm" class="form-control" maxlength="100" placeholder="Contoh: Budi Santoso">
                </div>
                <div class="form-group">
                    <label for="edit_jenis_supplier_id" class="form-label">Jenis Supplier</label>
                    <select id="edit_jenis_supplier_id" name="jenis_supplier_id" class="form-control">
                        <option value="">-- Pilih Jenis Supplier (Opsional) --</option>
                        @foreach ($jenisSupplierList as $js)
                            <option value="{{ $js->jenis_supplier_id }}">{{ $js->jenis_supplier_nm }} ({{ $js->jenis_supplier_cd }})</option>
                        @endforeach
                    </select>
                    @include('master_data.supplier.partials.jenis-baru', ['pre' => 'edit'])
                </div>
                <div class="form-group">
                    <label for="edit_kontak_no" class="form-label">Kontak / No Telepon</label>
                    <input type="text" id="edit_kontak_no" name="kontak_no" class="form-control">
                </div>
                <div class="form-group">
                    <label for="edit_email" class="form-label">Email Resmi Supplier (Untuk Kirim PO)</label>
                    <input type="email" id="edit_email" name="email" class="form-control" placeholder="Contoh: purchasing@supplier.com">
                </div>
                <div class="form-group">
                    <label for="edit_npwp_no" class="form-label">NPWP Supplier</label>
                    <input type="text" id="edit_npwp_no" name="npwp_no" class="form-control" maxlength="30" placeholder="15 atau 16 digit">
                </div>
                <div class="form-group">
                    <label for="edit_bank_nm" class="form-label">Bank</label>
                    <input type="text" id="edit_bank_nm" name="bank_nm" class="form-control" maxlength="50" placeholder="Contoh: BCA">
                </div>
                <div class="form-group">
                    <label for="edit_rekening_no" class="form-label">No. Rekening</label>
                    <input type="text" id="edit_rekening_no" name="rekening_no" class="form-control" maxlength="40" placeholder="Contoh: 0123456789">
                </div>
                <div class="form-group">
                    <label for="edit_top_hari" class="form-label">Term of Payment (TOP) / Tempo Bayar <span style="font-weight: 400; color: #64748b; font-size: 0.75rem;">(Hari)</span></label>
                    <input type="number" id="edit_top_hari" name="top_hari" min="0" max="365" class="form-control" value="14" placeholder="Contoh: 14">
                    <small style="color: #64748b; font-size: 0.75rem; display: block; margin-top: 0.25rem;">Default jangka waktu jatuh tempo tagihan setelah barang masuk (misal: 14 hari, 30 hari, atau 0 untuk COD/Tunai).</small>
                </div>
                <div class="form-group">
                    <label for="edit_alamat_txt" class="form-label">Alamat Lengkap</label>
                    <textarea id="edit_alamat_txt" name="alamat_txt" class="form-control" rows="2"></textarea>
                </div>
                <div class="form-group" style="margin-bottom: 0;">
                    <label for="edit_kota_nm" class="form-label">Kota</label>
                    <input type="text" id="edit_kota_nm" name="kota_nm" class="form-control" maxlength="100" placeholder="Contoh: Wonosobo">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('modalEditSupplier')">Batal</button>
                <button type="submit" class="btn btn-primary" style="font-weight: 700;">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

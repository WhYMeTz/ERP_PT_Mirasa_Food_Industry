{{-- MODAL TAMBAH SUPPLIER --}}
<div id="modalTambahSupplier" class="modal-backdrop">
    <div class="modal-dialog">
        <div class="modal-header">
            <h2 class="modal-title">Tambah Supplier Baru</h2>
            <button type="button" class="modal-close" onclick="closeModal('modalTambahSupplier')">&times;</button>
        </div>
        <form action="{{ route('master.supplier.store') }}" method="POST">
            @csrf
            <div class="modal-body" style="max-height: 65vh; overflow-y: auto;">
                <div class="form-group">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.375rem;">
                        <label for="create_supplier_cd" class="form-label" style="margin-bottom: 0;">Kode Supplier <span style="color:#ef4444;">*</span></label>
                        <button type="button" class="btn btn-secondary btn-sm" data-target="create_supplier_cd" onclick="const opt = document.getElementById('create_jenis_supplier_id').options[document.getElementById('create_jenis_supplier_id').selectedIndex]; fetchNextCode('supplier', 'create_supplier_cd', {name: document.getElementById('create_supplier_nm').value, jenis: opt?.dataset?.cd || ''})" style="padding: 0.2rem 0.6rem; font-size: 0.75rem;" title="Generate Kode Otomatis">
                            ↺ Auto Generate
                        </button>
                    </div>
                    <input type="text" id="create_supplier_cd" name="supplier_cd" value="{{ $nextSupplierCode ?? '' }}" class="form-control" placeholder="Contoh: SKG-UNT atau SUP-SMT" style="text-transform: uppercase;" required>
                    <small style="color: #64748b; font-size: 0.75rem; display: block; margin-top: 0.25rem;">Petani Singkong otomatis berawalan SKG- (misal: SKG-UNT), Vendor Industri berawalan SUP- (misal: SUP-SMT).</small>
                </div>
                <div class="form-group">
                    <label for="create_jenis_supplier_id" class="form-label">Jenis Supplier <span style="color:#ef4444;">*</span></label>
                    <select id="create_jenis_supplier_id" name="jenis_supplier_id" class="form-control" onchange="const opt = this.options[this.selectedIndex]; fetchNextCode('supplier', 'create_supplier_cd', {name: document.getElementById('create_supplier_nm')?.value || '', jenis: opt?.dataset?.cd || ''})" required>
                        <option value="">-- Pilih Jenis Supplier --</option>
                        @foreach ($jenisSupplierList as $js)
                            <option value="{{ $js->jenis_supplier_id }}" data-cd="{{ $js->jenis_supplier_cd }}">{{ $js->jenis_supplier_nm }} ({{ $js->jenis_supplier_cd }})</option>
                        @endforeach
                    </select>
                    @include('master_data.supplier.partials.jenis-baru', ['pre' => 'create'])
                </div>
                <div class="form-group">
                    <label for="create_supplier_nm" class="form-label">Nama Supplier / Mitra <span style="color:#ef4444;">*</span></label>
                    <input type="text" id="create_supplier_nm" name="supplier_nm" class="form-control" placeholder="Contoh: UNTUNG atau PT. SMART TBK" oninput="const opt = document.getElementById('create_jenis_supplier_id').options[document.getElementById('create_jenis_supplier_id').selectedIndex]; debounceCodeFromName('supplier', 'create_supplier_nm', 'create_supplier_cd', {jenis: opt?.dataset?.cd || ''})" required>
                </div>
                <div class="form-group">
                    <label for="create_cp_nm" class="form-label">CP (Contact Person)</label>
                    <input type="text" id="create_cp_nm" name="cp_nm" class="form-control" maxlength="100" placeholder="Contoh: Budi Santoso">
                </div>
                <div class="form-group">
                    <label for="create_kontak_no" class="form-label">Kontak / No Telepon (WhatsApp)</label>
                    <input type="text" id="create_kontak_no" name="kontak_no" class="form-control" placeholder="Contoh: 081234567890">
                </div>
                <div class="form-group">
                    <label for="create_email" class="form-label">Email Resmi Supplier (Untuk Kirim PO)</label>
                    <input type="email" id="create_email" name="email" class="form-control" placeholder="Contoh: purchasing@supplier.com">
                </div>
                <div class="form-group">
                    <label for="create_npwp_no" class="form-label">NPWP Supplier</label>
                    <input type="text" id="create_npwp_no" name="npwp_no" class="form-control" maxlength="30" placeholder="15 atau 16 digit">
                </div>
                <div class="form-group">
                    <label for="create_bank_nm" class="form-label">Bank</label>
                    <input type="text" id="create_bank_nm" name="bank_nm" class="form-control" maxlength="50" placeholder="Contoh: BCA">
                </div>
                <div class="form-group">
                    <label for="create_rekening_no" class="form-label">No. Rekening</label>
                    <input type="text" id="create_rekening_no" name="rekening_no" class="form-control" maxlength="40" placeholder="Contoh: 0123456789">
                </div>
                <div class="form-group">
                    <label for="create_top_hari" class="form-label">Term of Payment (TOP) / Tempo Bayar <span style="font-weight: 400; color: #64748b; font-size: 0.75rem;">(Hari)</span></label>
                    <input type="number" id="create_top_hari" name="top_hari" value="14" min="0" max="365" class="form-control" placeholder="Contoh: 14">
                    <small style="color: #64748b; font-size: 0.75rem; display: block; margin-top: 0.25rem;">Default jangka waktu jatuh tempo tagihan setelah barang masuk (misal: 14 hari, 30 hari, atau 0 untuk COD/Tunai).</small>
                </div>
                <div class="form-group">
                    <label for="create_alamat_txt" class="form-label">Alamat Lengkap</label>
                    <textarea id="create_alamat_txt" name="alamat_txt" class="form-control" rows="2" placeholder="Contoh: Desa Sukamaju, RT 02/05, Kec. Wonosobo"></textarea>
                </div>
                <div class="form-group" style="margin-bottom: 0;">
                    <label for="create_kota_nm" class="form-label">Kota</label>
                    <input type="text" id="create_kota_nm" name="kota_nm" class="form-control" maxlength="100" placeholder="Contoh: Wonosobo">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('modalTambahSupplier')">Batal</button>
                <button type="submit" class="btn btn-primary" style="font-weight: 700;">Simpan Supplier</button>
            </div>
        </form>
    </div>
</div>

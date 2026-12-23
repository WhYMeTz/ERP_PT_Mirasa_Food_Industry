{{-- MODAL EDIT DATA BARANG (CLEAN ENTERPRISE MINIMALIST) --}}
<div id="modalEditBarang" class="modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="modalEditBarangTitle">
    <div class="modal-dialog brg-modal-dialog">
        <div class="brg-modal-header">
            <div class="brg-modal-title-wrap">
                <span class="brg-modal-icon">
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                    </svg>
                </span>
                <div>
                    <h2 id="modalEditBarangTitle" class="brg-modal-title">Edit Data Barang</h2>
                    <p class="brg-modal-subtitle">Perbarui spesifikasi, satuan, harga standar, dan kebijakan retur</p>
                </div>
            </div>
            <button type="button" class="brg-modal-close" onclick="closeModal('modalEditBarang')" aria-label="Tutup modal">
                <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <form id="formEditBarang" method="POST" novalidate>
            @csrf
            @method('PUT')
            <input type="hidden" name="barang_id" id="edit_barang_id">
            <div class="brg-modal-body">
                <div class="brg-form-group">
                    <label for="edit_barang_cd" class="brg-form-label">Kode Barang <span class="brg-required">*</span></label>
                    <input type="text" id="edit_barang_cd" name="barang_cd" class="brg-form-control brg-mono-input" required>
                    <div class="field-error-text" data-error-for="edit_barang_cd"></div>
                </div>

                <div class="brg-form-grid">
                    <div class="brg-form-group">
                        <label for="edit_barang_nm" class="brg-form-label">Nama Barang <span class="brg-required">*</span></label>
                        <input type="text" id="edit_barang_nm" name="barang_nm" class="brg-form-control" required>
                        <div class="field-error-text" data-error-for="edit_barang_nm"></div>
                    </div>

                    <div class="brg-form-group">
                        <label for="edit_jenis_barang_id" class="brg-form-label">Jenis Barang <span class="brg-required">*</span></label>
                        <select id="edit_jenis_barang_id"
                                name="jenis_barang_id"
                                class="brg-form-control"
                                onchange="toggleKategoriOutputVisibility(this, 'grp_edit_kategori_output', 'edit_kategori_output_cd');"
                                required>
                            <option value="">-- Pilih Jenis Barang --</option>
                            @foreach($jenisBarangList as $jenis)
                                <option value="{{ $jenis->jenis_barang_id }}" data-cd="{{ $jenis->jenis_barang_cd }}">{{ $jenis->jenis_barang_nm }} ({{ $jenis->jenis_barang_cd }})</option>
                            @endforeach
                        </select>
                        <div class="field-error-text" data-error-for="edit_jenis_barang_id"></div>
                    </div>
                </div>

                <div class="brg-section-box brg-kategori-box" id="grp_edit_kategori_output" style="display: none;">
                    <div class="brg-label-row">
                        <label for="edit_kategori_output_cd" class="brg-form-label">Kategori Output Produksi</label>
                        <span class="brg-tag-chip">Khusus Olahan WIP / FG</span>
                    </div>
                    <select id="edit_kategori_output_cd" name="kategori_output_cd" class="brg-form-control">
                        <option value="">-- Bukan Output Produksi / Umum --</option>
                        @foreach(\App\Models\MasterData\MstBarang::KATEGORI_OUTPUT_LIST as $kCd => $kNm)
                            <option value="{{ $kCd }}">{{ $kNm }}</option>
                        @endforeach
                    </select>
                    <small class="brg-form-hint">Menentukan grup dropdown saat input hasil penggorengan curah di modul Produksi Pabrik.</small>
                </div>

                <div class="brg-form-grid">
                    <div class="brg-form-group">
                        <label for="edit_satuan_dasar_id" class="brg-form-label">Satuan Dasar (Kecil) <span class="brg-required">*</span></label>
                        <select id="edit_satuan_dasar_id" name="satuan_dasar_id" class="brg-form-control" required>
                            <option value="">-- Pilih Satuan Dasar --</option>
                            @foreach($satuanList as $satuan)
                                <option value="{{ $satuan->satuan_id }}">{{ $satuan->satuan_nm }} ({{ $satuan->satuan_cd }})</option>
                            @endforeach
                        </select>
                        <div class="field-error-text" data-error-for="edit_satuan_dasar_id"></div>
                    </div>

                    <div class="brg-form-group">
                        <label for="edit_satuan_besar_id" class="brg-form-label">Satuan Besar (Kemasan)</label>
                        <select id="edit_satuan_besar_id" name="satuan_besar_id" class="brg-form-control">
                            <option value="">-- Tidak Ada / Sama --</option>
                            @foreach($satuanList as $satuan)
                                <option value="{{ $satuan->satuan_id }}">{{ $satuan->satuan_nm }} ({{ $satuan->satuan_cd }})</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="brg-form-grid brg-form-grid-3">
                    <div class="brg-form-group">
                        <label for="edit_konversi_qty" class="brg-form-label">Nilai Konversi Qty <span class="brg-required">*</span></label>
                        <input type="number" step="0.0001" min="1" id="edit_konversi_qty" name="konversi_qty" class="brg-form-control tabular-nums" required>
                        <div class="field-error-text" data-error-for="edit_konversi_qty"></div>
                    </div>

                    <div class="brg-form-group">
                        <label for="edit_batas_minimum_qty" class="brg-form-label">Batas Minimum</label>
                        <input type="number" step="0.0001" min="0" id="edit_batas_minimum_qty" name="batas_minimum_qty" class="brg-form-control tabular-nums">
                        <div class="field-error-text" data-error-for="edit_batas_minimum_qty"></div>
                    </div>

                    <div class="brg-form-group">
                        <label for="edit_harga_beli_standar" class="brg-form-label">Harga Beli Standar (Rp)</label>
                        <input type="number" step="0.01" min="0" id="edit_harga_beli_standar" name="harga_beli_standar" class="brg-form-control tabular-nums">
                        <div class="field-error-text" data-error-for="edit_harga_beli_standar"></div>
                    </div>
                </div>
            </div>

            <div class="brg-modal-footer">
                <button type="button" class="brg-btn-secondary" onclick="closeModal('modalEditBarang')">Batal</button>
                <button type="submit" class="brg-btn-primary">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>
